<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class WorkOsNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public User $recipient,
        public string $type,
        public string $titleAr,
        public string $titleEn,
        public ?string $bodyAr = null,
        public ?string $bodyEn = null,
        public ?string $link = null,
    ) {}

    public function envelope(): Envelope
    {
        $isArabic = ($this->recipient->locale ?? 'ar') === 'ar';
        $subject = $isArabic
            ? "{$this->titleAr} — Novixa WorkOS"
            : "{$this->titleEn} — Novixa WorkOS";
        $replyAddress = (string) config('mail.reply_to.address', 'info@novixa.dev');
        $replyName = (string) config('mail.reply_to.name', 'Novixa');

        return new Envelope(
            subject: $subject,
            replyTo: $replyAddress !== '' ? [new Address($replyAddress, $replyName)] : [],
        );
    }

    public function headers(): Headers
    {
        $replyAddress = (string) config('mail.reply_to.address', 'info@novixa.dev');
        $headers = [
            'Auto-Submitted' => 'auto-generated',
            'X-Auto-Response-Suppress' => 'OOF, AutoReply',
            'X-Entity-Ref-ID' => 'workos-notif-'.$this->recipient->id.'-'.Str::uuid()->toString(),
        ];
        if ($replyAddress !== '') {
            $headers['List-Unsubscribe'] = "<mailto:{$replyAddress}?subject=unsubscribe-workos-notifications>";
        }

        return new Headers(text: $headers);
    }

    public function content(): Content
    {
        $baseUrl = rtrim((string) config('app.frontend_url', 'https://novixa-work-os.novixa.dev'), '/');
        $basePath = '/'.trim((string) config('app.frontend_base_path', '/app'), '/');
        if ($basePath === '/') {
            $basePath = '';
        }

        $targetPath = $this->link ? '/'.ltrim($this->link, '/') : '/dashboard';
        $actionUrl = $baseUrl.$basePath.$targetPath;

        $isArabic = ($this->recipient->locale ?? 'ar') === 'ar';
        $primaryTitle = $isArabic ? $this->titleAr : ($this->titleEn ?: $this->titleAr);
        $secondaryTitle = $isArabic ? $this->titleEn : $this->titleAr;
        $primaryBody = $isArabic ? $this->bodyAr : ($this->bodyEn ?: $this->bodyAr);
        $secondaryBody = $isArabic ? $this->bodyEn : $this->bodyAr;
        $ctaLabel = $isArabic ? 'عرض التفاصيل في المنظومة' : 'Open in Novixa WorkOS';

        $theme = $this->themeForType($this->type, $isArabic);

        return new Content(
            view: 'emails.workos-notification',
            text: 'emails.workos-notification-text',
            with: [
                'isArabic' => $isArabic,
                'dir' => $isArabic ? 'rtl' : 'ltr',
                'lang' => $isArabic ? 'ar' : 'en',
                'preheader' => $primaryBody ? mb_strimwidth($primaryBody, 0, 120, '...') : $primaryTitle,
                'recipient' => $this->recipient,
                'primaryTitle' => $primaryTitle,
                'secondaryTitle' => $secondaryTitle,
                'primaryBody' => $primaryBody,
                'secondaryBody' => $secondaryBody,
                'actionUrl' => $actionUrl,
                'ctaLabel' => $ctaLabel,
                'accentColor' => $theme['accent'],
                'badgeBg' => $theme['badgeBg'],
                'badgeText' => $theme['badgeText'],
                'badgeLabel' => $theme['label'],
            ],
        );
    }

    /** @return array{accent: string, badgeBg: string, badgeText: string, label: string} */
    private function themeForType(string $type, bool $isArabic): array
    {
        return match (true) {
            in_array($type, ['task.overdue', 'vault.expired', 'finance.payment_overdue'], true) => [
                'accent' => '#E11D48',
                'badgeBg' => '#4C0519',
                'badgeText' => '#FDA4AF',
                'label' => $isArabic ? 'تنبيه عاجل' : 'URGENT ALERT',
            ],
            in_array($type, ['task.due_today', 'task.due_soon', 'vault.expiring_soon', 'vault.expires_today', 'vault.reminder', 'finance.payment_due'], true) => [
                'accent' => '#D97706',
                'badgeBg' => '#451A03',
                'badgeText' => '#FCD34D',
                'label' => $isArabic ? 'تذكير وموعد' : 'REMINDER',
            ],
            $type === 'deal.won' => [
                'accent' => '#059669',
                'badgeBg' => '#022C22',
                'badgeText' => '#6EE7B7',
                'label' => $isArabic ? 'صفقة رابحة' : 'DEAL WON',
            ],
            str_starts_with($type, 'project.') || str_starts_with($type, 'sprint.') => [
                'accent' => '#0D9488',
                'badgeBg' => '#042F2E',
                'badgeText' => '#5EEAD4',
                'label' => $isArabic ? 'المشاريع' : 'PROJECTS',
            ],
            str_starts_with($type, 'task.') || $type === 'comment.added' => [
                'accent' => '#2563EB',
                'badgeBg' => '#172554',
                'badgeText' => '#93C5FD',
                'label' => $isArabic ? 'المهام والتعاون' : 'TASKS',
            ],
            default => [
                'accent' => '#2563EB',
                'badgeBg' => '#1E293B',
                'badgeText' => '#CBD5E1',
                'label' => $isArabic ? 'إشعار المنظومة' : 'WORKOS UPDATE',
            ],
        };
    }
}
