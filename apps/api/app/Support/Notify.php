<?php

namespace App\Support;

use App\Mail\WorkOsNotificationMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

final class Notify
{
    /**
     * Sends one notification (in-app + queued email) to each active recipient.
     * With a dedupe key, a user gets it only once ever.
     *
     * @param  iterable<User|null>  $users
     * @return int how many were sent
     */
    public static function send(
        iterable $users,
        string $type,
        string $ar,
        string $en,
        string $link,
        ?string $dedupeKey = null,
        ?string $bodyAr = null,
        ?string $bodyEn = null,
        bool $sendEmail = true,
    ): int {
        $recipients = (new Collection($users))->filter(fn (?User $u) => $u !== null && $u->is_active)->unique('id');
        $sent = 0;

        foreach ($recipients as $user) {
            $values = [
                'user_id' => $user->id,
                'type' => $type,
                'title_ar' => mb_substr($ar, 0, 255),
                'title_en' => mb_substr($en, 0, 255),
                'body_ar' => $bodyAr,
                'body_en' => $bodyEn,
                'link' => $link,
            ];
            $notification = $dedupeKey === null
                ? Notification::create($values)
                : Notification::firstOrCreate(['user_id' => $user->id, 'dedupe_key' => $dedupeKey], $values);

            if ($notification->wasRecentlyCreated) {
                $sent++;

                if ($sendEmail && ! empty($user->email)) {
                    try {
                        Mail::to($user->email)->queue(new WorkOsNotificationMail(
                            $user,
                            $type,
                            $values['title_ar'],
                            $values['title_en'],
                            $bodyAr,
                            $bodyEn,
                            $link,
                        ));
                    } catch (\Throwable $e) {
                        Log::warning('Failed to queue notification email', [
                            'user_id' => $user->id,
                            'type' => $type,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        }

        return $sent;
    }
}
