<?php

namespace App\Modules\Work\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectSprint;
use App\Models\Task;
use App\Modules\Projects\Services\ProjectProgress;
use App\Modules\Work\Resources\TaskResource;
use App\Modules\Work\Services\TaskEstimator;
use App\Modules\Work\Services\TaskWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Automatic estimates and drag-and-drop planning. */
class TaskPlanningController extends Controller
{
    public function __construct(private readonly TaskEstimator $estimator) {}

    /** A suggestion for a task that is still being written. Nothing is saved. */
    public function suggest(Request $request): JsonResponse
    {
        $this->authorize('create', Task::class);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'sprint_id' => ['nullable', 'integer', 'exists:project_sprints,id'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $estimate = $this->estimator->estimate($validated['title'], $validated['description'] ?? null);
        $project = isset($validated['project_id']) ? Project::with('members')->find($validated['project_id']) : null;
        $sprint = isset($validated['sprint_id'])
            ? ProjectSprint::where('project_id', $project?->id)->find($validated['sprint_id'])
            : $project?->sprints()->where('status', 'active')->first();
        $assignee = isset($validated['assignee_id'])
            ? null
            : ($project ? $this->estimator->leastBusy($project->members->where('is_active', true)->where('role', '!=', 'guest')) : null);
        $assigneeId = $validated['assignee_id'] ?? $assignee?->id;

        return response()->json(['suggestion' => $estimate + [
            'due_date' => $this->estimator->dueDate($estimate['hours'], $assigneeId, $sprint),
            'sprint_id' => $sprint?->id,
            'assignee' => $assignee ? ['id' => $assignee->id, 'name' => $assignee->name] : null,
        ]]);
    }

    /** Estimates every task of a project that has no weight yet. */
    public function estimateProject(Project $project, ProjectProgress $progress): JsonResponse
    {
        $this->authorize('update', $project);

        $tasks = $project->tasks()->whereNull('parent_id')->whereNull('points')->get();
        DB::transaction(function () use ($tasks, $project, $progress) {
            foreach ($tasks as $task) {
                $this->estimator->fill($task);
                $task->saveQuietly();
            }
            $progress->refresh($project);
        });
        AuditLog::log('project.tasks_estimated', $project, ['tasks' => $tasks->count()]);

        return response()->json(['message' => "تم تقدير {$tasks->count()} مهمة / {$tasks->count()} tasks estimated", 'estimated' => $tasks->count()]);
    }

    /** Drops a task into a board column (status, sprint or person) at a position. */
    public function move(Request $request, Task $task, TaskWorkflow $workflow): JsonResponse
    {
        $this->authorize('update', $task);
        $validated = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(Task::STATUSES)],
            'sprint_id' => ['sometimes', 'nullable', 'integer', Rule::exists('project_sprints', 'id')->where('project_id', $task->project_id)],
            'assignee_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('is_active', true)],
            // The column's tasks in their new order.
            'ordered_ids' => ['sometimes', 'array', 'max:500'],
            'ordered_ids.*' => ['integer'],
        ]);
        $order = $validated['ordered_ids'] ?? [];
        unset($validated['ordered_ids']);

        DB::transaction(function () use ($task, $validated, $order, $workflow, $request) {
            [$assignee, $status] = [$task->assignee_id, $task->status];
            $task->fill($validated);
            $workflow->prepare($task);
            $changed = array_keys($task->getDirty());
            $task->save();

            // Only tasks next to this one: a request cannot reorder other projects.
            foreach ($order as $position => $id) {
                Task::query()->whereKey($id)->where('project_id', $task->project_id)->toBase()->update(['kanban_order' => $position]);
            }
            $workflow->announce($task, $request->user(), $assignee, $status);
            if ($changed !== []) {
                AuditLog::log('task.updated', $task, ['updated_fields' => $changed]);
            }
        });

        return response()->json(['task' => new TaskResource($task->refresh()->load(['project', 'assignee', 'reporter', 'labels']))]);
    }
}
