<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Support\Notify;
use Illuminate\Console\Command;

/**
 * Scheduled hourly. Notifies assignees (and project leads) about tasks that are due soon,
 * due today, or overdue. Idempotent: each (user, task, kind, day-for-overdue) is sent once.
 */
class SendDeadlineReminders extends Command
{
    protected $signature = 'workos:deadline-reminders {--days=2 : Warn this many days before the deadline}';

    protected $description = 'Send due-soon / overdue task notifications and emails';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $today = now()->startOfDay();
        $sent = 0;

        $tasks = Task::query()
            ->with(['assignee', 'project.lead'])
            ->whereNotNull('due_date')
            ->whereNotIn('status', ['done', 'cancelled'])
            ->whereNull('archived_at')
            ->where('due_date', '<=', $today->copy()->addDays($days))
            ->get();

        foreach ($tasks as $task) {
            $daysLeft = (int) $today->diffInDays($task->due_date->startOfDay(), false);
            $recipients = collect([$task->assignee, $task->project?->lead])
                ->filter(fn ($u) => $u && $u->is_active)->unique('id');

            if ($daysLeft < 0) {
                $kind = 'task.overdue';
                $key = "overdue:{$task->id}:{$today->toDateString()}"; // once per day
                $ar = 'متأخرة منذ '.abs($daysLeft)." يوم: {$task->code} {$task->title_ar}";
                $en = 'Overdue by '.abs($daysLeft)." day(s): {$task->code}";
            } elseif ($daysLeft === 0) {
                $kind = 'task.due_today';
                $key = "due_today:{$task->id}";
                $ar = "موعد تسليمها اليوم: {$task->code} {$task->title_ar}";
                $en = "Due today: {$task->code}";
            } else {
                $kind = 'task.due_soon';
                $key = "due_soon:{$task->id}";
                $ar = "تقترب من الموعد ($daysLeft يوم): {$task->code} {$task->title_ar}";
                $en = "Due in {$daysLeft} day(s): {$task->code}";
            }

            $sent += Notify::send(
                $recipients,
                $kind,
                $ar,
                $en,
                "/tasks?code={$task->code}",
                dedupeKey: $key,
                bodyAr: $task->title_ar,
                bodyEn: $task->title_en ?: $task->title_ar,
            );
        }

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
