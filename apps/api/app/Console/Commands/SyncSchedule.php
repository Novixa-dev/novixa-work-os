<?php

namespace App\Console\Commands;

use App\Models\ProjectSprint;
use App\Models\ProjectTransaction;
use App\Models\User;
use App\Support\Notify;
use App\Support\WorkRules;
use Illuminate\Console\Command;

/** Scheduled hourly: moves sprints with the calendar and reminds about client payments. */
class SyncSchedule extends Command
{
    protected $signature = 'workos:sync-schedule';

    protected $description = 'Start and close sprints by date and send payment reminders';

    public function handle(): int
    {
        if (WorkRules::all()['auto_sprints']) {
            $this->closeSprints();
            $this->startSprints();
        }
        $this->remindAboutPayments();

        return self::SUCCESS;
    }

    private function closeSprints(): void
    {
        $ended = ProjectSprint::query()->with('project.lead')->where('status', 'active')->where('end_date', '<', now()->startOfDay())->get();

        foreach ($ended as $sprint) {
            $open = $sprint->tasks()->whereNotIn('status', ['done', 'cancelled'])->count();
            if ($open === 0) {
                $sprint->update(['status' => 'completed', 'completed_at' => now()]);

                continue;
            }
            // Where unfinished work goes is the lead's decision.
            Notify::send(
                [$sprint->project->lead], 'sprint.ended',
                "انتهى موعد {$sprint->name_ar} وبقيت {$open} مهمة، أغلقه وانقل المتبقي", 'Sprint '.$sprint->number." of {$sprint->project->code} ended with {$open} open task(s)",
                "/projects/{$sprint->project_id}?tab=sprints", "sprint_ended:{$sprint->id}"
            );
        }
    }

    private function startSprints(): void
    {
        $due = ProjectSprint::query()->with('project.members')->where('status', 'planned')
            ->where('start_date', '<=', now())->where('end_date', '>=', now()->startOfDay())
            ->whereHas('project', fn ($q) => $q->whereIn('status', ['planning', 'active']))
            ->orderBy('number')->get();

        foreach ($due as $sprint) {
            if (ProjectSprint::where('project_id', $sprint->project_id)->where('status', 'active')->exists()) {
                continue;
            }
            $sprint->update(['status' => 'active']);
            Notify::send(
                $sprint->project->members->where('role', '!=', 'guest'), 'sprint.started',
                "بدأ {$sprint->name_ar} في مشروع {$sprint->project->name_ar}", 'Sprint '.$sprint->number." of {$sprint->project->code} started",
                "/projects/{$sprint->project_id}?tab=sprints", "sprint_started:{$sprint->id}"
            );
        }
    }

    private function remindAboutPayments(): void
    {
        $payments = ProjectTransaction::query()->with('project')->where('kind', 'client_payment')->whereNull('paid_on')
            ->where('due_date', '<=', now()->addDays(3))->get();
        $admins = User::query()->whereIn('role', ['owner', 'admin'])->get();

        foreach ($payments as $payment) {
            $late = $payment->due_date?->lt(now()->startOfDay());
            Notify::send(
                $admins, $late ? 'finance.payment_overdue' : 'finance.payment_due',
                ($late ? 'دفعة عميل متأخرة: ' : 'دفعة عميل تستحق قريبًا: ')."{$payment->title} ({$payment->project->name_ar})",
                ($late ? 'Client payment overdue: ' : 'Client payment due soon: ')."{$payment->title} ({$payment->project->code})",
                "/projects/{$payment->project_id}?tab=finance", ($late ? 'payment_late:' : 'payment_due:').$payment->id
            );
        }
    }
}
