<?php

namespace App\Modules\Work\Services;

use App\Models\Task;
use App\Models\User;
use App\Support\Notify;

/** What moving a task from one state to another means for its dates and for the people around it. */
class TaskWorkflow
{
    /**
     * Fills the dates that follow from the task's new state. Call before saving.
     */
    public function prepare(Task $task): void
    {
        if ($task->isDirty('status') || ! $task->exists) {
            $task->completed_at = $task->status === 'done' ? ($task->completed_at ?? now()) : null;
            if ($task->status === 'in_progress') {
                $task->start_date ??= now();
            }
        }

        // Work planned into a sprint without its own deadline is due when the sprint ends.
        if ($task->isDirty('sprint_id') && $task->sprint_id !== null && $task->due_date === null) {
            $task->due_date = $task->sprint()->first()?->end_date;
        }
    }

    /** Tells the people concerned, never the person who made the change. Call after saving. */
    public function announce(Task $task, User $actor, ?int $previousAssigneeId, ?string $previousStatus): void
    {
        $link = "/tasks?code={$task->code}";

        if ($task->assignee_id !== $previousAssigneeId) {
            Notify::send(
                $this->others([$task->assignee()->first()], $actor), 'task.assigned',
                "تم تعيين مهمة لك: {$task->title_ar}", "Task assigned to you: {$task->code}", $link,
                bodyAr: "قام {$actor->name} بتعيينك للمهمة {$task->code}", bodyEn: "{$actor->name} assigned you to task {$task->code}"
            );
        }

        if ($previousStatus === null || $task->status === $previousStatus) {
            return;
        }

        if ($task->status === 'in_review') {
            Notify::send(
                $this->others([$task->reporter()->first(), $task->project?->lead], $actor), 'task.in_review',
                "بانتظار مراجعتك: {$task->code} {$task->title_ar}", "Waiting for your review: {$task->code}", $link
            );
        }

        if ($task->status === 'done') {
            Notify::send(
                $this->others([$task->reporter()->first(), ...$task->watchers()->get()], $actor), 'task.done',
                "أنجز {$actor->name} المهمة {$task->code} {$task->title_ar}", "{$actor->name} finished {$task->code}", $link
            );
            $this->announceUnblocked($task, $actor);
        }
    }

    private function announceUnblocked(Task $task, User $actor): void
    {
        foreach ($task->dependents()->wherePivot('type', 'blocks')->with('assignee')->whereNotIn('status', ['done', 'cancelled'])->get() as $next) {
            if (! $next->isBlocked()) {
                Notify::send(
                    $this->others([$next->assignee], $actor), 'task.unblocked',
                    "يمكنك البدء الآن: {$next->code} {$next->title_ar}", "You can start now: {$next->code}", "/tasks?code={$next->code}"
                );
            }
        }
    }

    /**
     * @param  list<User|null>  $users
     * @return list<User|null>
     */
    private function others(array $users, User $actor): array
    {
        return array_values(array_filter($users, fn (?User $u) => $u?->id !== $actor->id));
    }
}
