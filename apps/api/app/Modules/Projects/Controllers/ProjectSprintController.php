<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectSprint;
use App\Modules\Projects\Resources\SprintResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectSprintController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);
        $validated = $request->validate($this->rules($project));

        $sprint = DB::transaction(function () use ($project, $validated) {
            // Locking the project serialises numbering and the single-active-sprint check.
            Project::whereKey($project->id)->lockForUpdate()->first();
            $validated['number'] ??= (int) $project->sprints()->max('number') + 1;
            $this->guardSingleActive($project, $validated['status'] ?? 'planned');

            $sprint = $project->sprints()->create($validated + $this->completion($validated['status'] ?? 'planned'));
            AuditLog::log('project.sprint_added', $project, ['sprint_id' => $sprint->id, 'number' => $sprint->number]);

            return $sprint;
        });

        return response()->json([
            'message' => 'تمت إضافة السبرنت / Sprint added',
            'sprint' => new SprintResource($sprint),
        ], 201);
    }

    public function update(Request $request, Project $project, ProjectSprint $sprint): JsonResponse
    {
        abort_unless($sprint->project_id === $project->id, 404);
        $this->authorize('update', $project);

        // Compare a lone end_date with the stored start_date (and the reverse).
        $request->mergeIfMissing([
            'start_date' => $sprint->start_date?->format('Y-m-d'),
            'end_date' => $sprint->end_date?->format('Y-m-d'),
        ]);
        $validated = $request->validate($this->rules($project, $sprint) + [
            // When closing a sprint, unfinished tasks may move to another sprint of the same project.
            'carry_over_to' => [
                'nullable', 'integer',
                Rule::notIn([$sprint->id]),
                Rule::exists('project_sprints', 'id')->where('project_id', $project->id)->whereNot('status', 'completed'),
            ],
        ]);
        $carryOverTo = $validated['carry_over_to'] ?? null;
        unset($validated['carry_over_to']);

        DB::transaction(function () use ($project, $sprint, $validated, $carryOverTo) {
            Project::whereKey($project->id)->lockForUpdate()->first();
            $status = $validated['status'] ?? $sprint->status;
            $this->guardSingleActive($project, $status, $sprint->id);

            $moved = 0;
            if ($status !== $sprint->status) {
                $validated += $this->completion($status);
                if ($status === 'completed' && $carryOverTo !== null) {
                    $moved = $this->carryOver($project, $sprint, $carryOverTo);
                }
            }

            $previousEnd = $sprint->end_date?->format('Y-m-d');
            $sprint->update($validated);
            $newEnd = $sprint->fresh()?->end_date?->format('Y-m-d');
            // Open tasks that were due at the end of the sprint move with it.
            if ($previousEnd !== null && $newEnd !== null && $newEnd !== $previousEnd) {
                $sprint->tasks()->whereNotIn('status', ['done', 'cancelled'])->whereDate('due_date', $previousEnd)->update(['due_date' => $newEnd]);
            }
            AuditLog::log('project.sprint_updated', $project, [
                'sprint_id' => $sprint->id,
                'status' => $sprint->status,
                'carried_over' => $moved,
            ]);
        });

        return response()->json([
            'message' => 'تم تحديث السبرنت / Sprint updated',
            'sprint' => new SprintResource($sprint),
        ]);
    }

    public function destroy(Project $project, ProjectSprint $sprint): JsonResponse
    {
        abort_unless($sprint->project_id === $project->id, 404);
        $this->authorize('update', $project);

        // The foreign key returns the sprint's tasks to the project backlog (sprint_id = null).
        $sprint->delete();
        AuditLog::log('project.sprint_deleted', $project, ['sprint_id' => $sprint->id, 'number' => $sprint->number]);

        return response()->json(['message' => 'تم حذف السبرنت وبقيت مهامه في المشروع / Sprint deleted, its tasks were kept']);
    }

    /** Moves unfinished tasks to the next sprint. Deadlines that the move makes impossible follow the new sprint. */
    private function carryOver(Project $project, ProjectSprint $from, int $toId): int
    {
        $open = fn () => $from->tasks()->whereNotIn('status', ['done', 'cancelled']);
        $newEnd = $project->sprints()->whereKey($toId)->first()?->end_date?->format('Y-m-d');

        if ($newEnd !== null) {
            $open()->where(fn ($q) => $q->whereNull('due_date')->orWhere('due_date', '<=', $from->end_date ?? now()))->update(['due_date' => $newEnd]);
        }

        return $open()->update(['sprint_id' => $toId]);
    }

    /** @return array<string, mixed> */
    private function rules(Project $project, ?ProjectSprint $sprint = null): array
    {
        return [
            'number' => [
                $sprint ? 'sometimes' : 'nullable', 'integer', 'min:0', 'max:999',
                Rule::unique('project_sprints')->where('project_id', $project->id)->ignore($sprint?->id),
            ],
            'name_ar' => [...($sprint ? ['sometimes'] : []), 'required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'goal_ar' => ['nullable', 'string', 'max:2000'],
            'goal_en' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'status' => ['sometimes', 'required', Rule::in(ProjectSprint::STATUSES)],
        ];
    }

    /** @return array{completed_at: ?Carbon} */
    private function completion(string $status): array
    {
        return ['completed_at' => $status === 'completed' ? now() : null];
    }

    private function guardSingleActive(Project $project, string $status, ?int $exceptId = null): void
    {
        if ($status !== 'active') {
            return;
        }

        if ($project->sprints()->where('status', 'active')->whereKeyNot($exceptId ?? 0)->exists()) {
            throw ValidationException::withMessages([
                'status' => 'يوجد سبرنت نشط آخر، أغلقه أولاً / Another sprint is active, complete it first',
            ]);
        }
    }
}
