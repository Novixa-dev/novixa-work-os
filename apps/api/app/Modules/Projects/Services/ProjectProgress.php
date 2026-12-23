<?php

namespace App\Modules\Projects\Services;

use App\Models\Project;
use App\Models\Task;
use App\Support\Notify;
use App\Support\WorkRules;

/** Keeps a project's progress, milestones and status in step with its tasks. */
class ProjectProgress
{
    public function refresh(Project $project): void
    {
        $project->recalculateProgress();

        if (WorkRules::all()['auto_milestones']) {
            $this->syncMilestones($project);
        }

        $started = $project->tasks()->whereIn('status', ['in_progress', 'in_review', 'done'])->exists();
        if ($project->status === 'planning' && $started) {
            $project->update(['status' => 'active']);
        }

        if ($project->status === 'active' && $project->progress_percentage === 100) {
            Notify::send(
                [$project->lead], 'project.all_done',
                "اكتملت كل مهام {$project->name_ar}، راجع المشروع وأغلقه", "Every task of {$project->code} is done, review and close it",
                "/projects/{$project->id}", "project_done:{$project->id}"
            );
        }
    }

    /** A milestone that has tasks follows them; one without tasks stays as the team set it. */
    private function syncMilestones(Project $project): void
    {
        $counts = $project->tasks()->whereNull('parent_id')->whereNotNull('milestone_id')->where('status', '!=', 'cancelled')
            ->groupBy('milestone_id')
            ->selectRaw("milestone_id, COUNT(*) as total, SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as done, SUM(CASE WHEN status IN ('done', 'in_progress', 'in_review') THEN 1 ELSE 0 END) as started")
            ->toBase()->get()->keyBy('milestone_id');

        foreach ($project->milestones()->whereKey($counts->keys())->get() as $milestone) {
            $row = $counts[$milestone->id];
            $status = match (true) {
                (int) $row->done === (int) $row->total => 'completed',
                (int) $row->started > 0 => 'in_progress',
                default => 'pending',
            };
            if ($status !== $milestone->status) {
                $milestone->update(['status' => $status, 'completed_at' => $status === 'completed' ? now() : null]);
            }
        }
    }

    /** Called for every saved or deleted task, so no code path can forget to update the project. */
    public function taskChanged(Task $task): void
    {
        $previous = $task->wasChanged('project_id') ? ($task->getPrevious()['project_id'] ?? null) : null;

        foreach (Project::query()->whereKey(array_filter([$task->project_id, $previous]))->get() as $project) {
            $this->refresh($project);
        }
    }
}
