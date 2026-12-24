<?php

namespace App\Console\Commands;

use App\Models\CompanyAccount;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Console\Command;

/**
 * Scheduled hourly. Sends in-app and email reminders for Company Vault items:
 * upcoming subscription/domain/server expirations and custom scheduled reminders.
 */
class SendAccountReminders extends Command
{
    protected $signature = 'workos:account-reminders';

    protected $description = 'Send renewal, expiration, and custom reminder notifications for company accounts';

    public function handle(): int
    {
        $today = now()->startOfDay();
        $sent = 0;

        $admins = User::query()
            ->where('is_active', true)
            ->whereIn('role', ['owner', 'admin'])
            ->get();

        $accounts = CompanyAccount::query()
            ->with('owner')
            ->whereNotIn('status', ['archived', 'paused'])
            ->where(function ($q) use ($today) {
                $q->whereNotNull('expires_at')
                    ->orWhere(function ($q2) use ($today) {
                        $q2->whereNotNull('remind_at')
                            ->whereDate('remind_at', '<=', $today->toDateString());
                    });
            })
            ->get();

        foreach ($accounts as $account) {
            $recipients = $admins->when(
                $account->owner && $account->owner->is_active && $account->owner->can('view', $account),
                fn ($c) => $c->push($account->owner)
            )->unique('id');

            if ($account->expires_at !== null) {
                $daysLeft = (int) $today->diffInDays($account->expires_at->startOfDay(), false);
                $warnDays = max(1, (int) $account->remind_days_before);

                if ($daysLeft < 0 && $daysLeft >= -30) {
                    $sent += Notify::send(
                        $recipients,
                        'vault.expired',
                        'انتهى الاشتراك/الصلاحية: '.$account->title,
                        'Expired account/subscription: '.$account->title,
                        '/vault',
                        dedupeKey: "vault_expired:{$account->id}:{$today->toDateString()}",
                        bodyAr: $account->reminder_note ?: "انتهى بتاريخ {$account->expires_at->toDateString()}. يرجى المراجعة والتجديد.",
                        bodyEn: $account->reminder_note ?: "Expired on {$account->expires_at->toDateString()}. Please review and renew.",
                    );
                } elseif ($daysLeft === 0) {
                    $sent += Notify::send(
                        $recipients,
                        'vault.expires_today',
                        'ينتهي اليوم: '.$account->title,
                        'Expires today: '.$account->title,
                        '/vault',
                        dedupeKey: "vault_today:{$account->id}:{$account->expires_at->toDateString()}",
                        bodyAr: $account->reminder_note ?: 'موعد الانتهاء/التجديد هو اليوم.',
                        bodyEn: $account->reminder_note ?: 'Expiration or renewal date is today.',
                    );
                } elseif ($daysLeft > 0 && $daysLeft <= $warnDays) {
                    $sent += Notify::send(
                        $recipients,
                        'vault.expiring_soon',
                        "ينتهي خلال {$daysLeft} يوم: {$account->title}",
                        "Expiring in {$daysLeft} day(s): {$account->title}",
                        '/vault',
                        dedupeKey: "vault_soon:{$account->id}:{$account->expires_at->toDateString()}",
                        bodyAr: $account->reminder_note ?: "تاريخ الانتهاء: {$account->expires_at->toDateString()}",
                        bodyEn: $account->reminder_note ?: "Expiration date: {$account->expires_at->toDateString()}",
                    );
                }
            }

            if ($account->remind_at !== null && $account->remind_at->startOfDay()->lte($today) && $account->remind_at->startOfDay()->gte($today->copy()->subDays(7))) {
                $sent += Notify::send(
                    $recipients,
                    'vault.reminder',
                    'تذكير مجدول: '.$account->title,
                    'Scheduled reminder: '.$account->title,
                    '/vault',
                    dedupeKey: "vault_remind:{$account->id}:{$account->remind_at->toDateString()}",
                    bodyAr: $account->reminder_note ?: ($account->plans ?: $account->notes),
                    bodyEn: $account->reminder_note ?: ($account->plans ?: $account->notes),
                );
            }
        }

        $this->info("Account reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
