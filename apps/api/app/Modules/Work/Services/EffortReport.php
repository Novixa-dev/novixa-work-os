<?php

namespace App\Modules\Work\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskTimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Who did how much. Effort is the weight (points) of finished tasks, credited to the task's assignee.
 *
 * Subtasks are a checklist inside their parent, so only main tasks count and nothing is counted twice.
 */
class EffortReport
{
    /**
     * One row per person, most effort first.
     *
     * @return Collection<int, array{user: array{id: int, name: string, job_title: string|null}, done_tasks: int, done_points: int, effort_percent: float, open_tasks: int, open_points: int, overdue_tasks: int, hours_logged: float, hours_estimated: float, on_time_percent: int|null}>
     */
    public function rows(?Project $project = null, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $people = ($project ? $project->members() : User::query())->where('users.role', '!=', 'guest')->where('users.is_active', true)->get()->keyBy('id');

        $done = $this->tasks($project)->where('status', 'done')
            ->when($from, fn ($q) => $q->where('completed_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('completed_at', '<=', $to))
            ->get(['id', 'assignee_id', 'points', 'due_date', 'completed_at', 'estimated_hours'])->groupBy('assignee_id');
        $open = $this->tasks($project)->whereNotIn('status', ['done', 'cancelled'])
            ->get(['id', 'assignee_id', 'points', 'due_date', 'status'])->groupBy('assignee_id');
        $minutes = TaskTimeEntry::query()
            ->when($project, fn ($q) => $q->whereHas('task', fn ($t) => $t->where('project_id', $project->id)))
            ->when($from, fn ($q) => $q->where('spent_on', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('spent_on', '<=', $to->toDateString()))
            ->groupBy('user_id')->selectRaw('user_id, SUM(minutes) as total')->pluck('total', 'user_id');

        // Someone who left the project keeps the credit for what they did.
        $missing = $done->keys()->merge($open->keys())->merge($minutes->keys())->unique()->diff($people->keys());
        $people = $people->union(User::query()->whereKey($missing)->where('role', '!=', 'guest')->get()->keyBy('id'));

        $totalPoints = $people->sum(fn (User $u) => $this->points($done->get($u->id)));

        return $people->map(function (User $user) use ($done, $open, $minutes, $totalPoints) {
            $finished = $done->get($user->id, new Collection);
            $current = $open->get($user->id, new Collection);
            $points = $this->points($finished);
            $withDeadline = $finished->filter(fn (Task $t) => $t->due_date !== null && $t->completed_at !== null);
            $onTime = $withDeadline->filter(fn (Task $t) => $t->completed_at->lte($t->due_date->copy()->endOfDay()));

            return [
                'user' => ['id' => $user->id, 'name' => $user->name, 'job_title' => $user->job_title],
                'done_tasks' => $finished->count(),
                'done_points' => $points,
                'effort_percent' => $totalPoints > 0 ? round($points / $totalPoints * 100, 1) : 0.0,
                'open_tasks' => $current->count(),
                'open_points' => $this->points($current),
                'overdue_tasks' => $current->filter(fn (Task $t) => $t->due_date?->lt(now()->startOfDay()))->count(),
                'hours_logged' => round((int) ($minutes[$user->id] ?? 0) / 60, 1),
                'hours_estimated' => round((float) $finished->sum('estimated_hours'), 1),
                'on_time_percent' => $withDeadline->isEmpty() ? null : (int) round($onTime->count() / $withDeadline->count() * 100),
            ];
        })->sortBy([['done_points', 'desc'], ['open_points', 'desc']])->values();
    }

    /** @return Builder<Task> */
    private function tasks(?Project $project): Builder
    {
        return Task::query()->whereNull('parent_id')->whereNotNull('assignee_id')
            ->when($project, fn ($q) => $q->where('project_id', $project->id));
    }

    /** @param  Collection<int, Task>|null  $tasks */
    private function points(?Collection $tasks): int
    {
        return (int) ($tasks?->sum(fn (Task $t) => $t->points ?? 1) ?? 0);
    }
}
