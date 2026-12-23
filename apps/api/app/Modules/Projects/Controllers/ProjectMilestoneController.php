<?php

namespace App\Modules\Projects\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Modules\Projects\Resources\MilestoneResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectMilestoneController extends Controller
{
    public function store(Request $request, Project $project): JsonResponse
    {
        $this->authorize('update', $project);

        $milestone = new ProjectMilestone($this->validated($request, creating: true));
        $this->syncCompletion($milestone);
        $project->milestones()->save($milestone);
        AuditLog::log('project.milestone_added', $project, ['milestone_id' => $milestone->id]);

        return response()->json([
            'message' => 'تمت إضافة المحطة / Milestone added',
            'milestone' => new MilestoneResource($milestone),
        ], 201);
    }

    public function update(Request $request, Project $project, ProjectMilestone $milestone): JsonResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);
        $this->authorize('update', $project);

        $milestone->fill($this->validated($request, creating: false));
        $this->syncCompletion($milestone);
        $milestone->save();
        AuditLog::log('project.milestone_updated', $project, [
            'milestone_id' => $milestone->id,
            'status' => $milestone->status,
        ]);

        return response()->json([
            'message' => 'تم تحديث المحطة / Milestone updated',
            'milestone' => new MilestoneResource($milestone),
        ]);
    }

    public function destroy(Project $project, ProjectMilestone $milestone): JsonResponse
    {
        abort_unless($milestone->project_id === $project->id, 404);
        $this->authorize('update', $project);

        $milestone->delete();
        AuditLog::log('project.milestone_deleted', $project, ['milestone_id' => $milestone->id]);

        return response()->json(['message' => 'تم حذف المحطة / Milestone deleted']);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $creating): array
    {
        return $request->validate([
            'title_ar' => [...($creating ? [] : ['sometimes']), 'required', 'string', 'max:255'],
            'title_en' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'status' => ['sometimes', 'required', Rule::in(ProjectMilestone::STATUSES)],
        ]);
    }

    private function syncCompletion(ProjectMilestone $milestone): void
    {
        $milestone->completed_at = $milestone->status === 'completed' ? ($milestone->completed_at ?? now()) : null;
    }
}
