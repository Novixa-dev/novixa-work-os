<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Mime\Email;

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

        return new Envelope(
            subject: $subject,
            replyTo: [new Address('info@novixa.dev', 'Novixa')],
        );
    }

    public function content(): Content
    {
        $baseUrl = rtrim((string) config('app.frontend_url', 'https://novixa-work-os.novixa.dev'), '/');
        $basePath = '/'.trim((string) config('app.frontend_base_path', '/app'), '/');
        if ($basePath === '/') {
            $basePath = '';
        }

        $targetPath = $this->link ? '/'.ltrim($this->link, '/') : '/dashboard';
        $rawActionUrl = $baseUrl.$basePath.$targetPath;
        $actionUrl = e($rawActionUrl);

        $isArabic = ($this->recipient->locale ?? 'ar') === 'ar';
        $dir = $isArabic ? 'rtl' : 'ltr';
        $lang = $isArabic ? 'ar' : 'en';

        $name = e($this->recipient->name);
        $primaryTitle = e($isArabic ? $this->titleAr : ($this->titleEn ?: $this->titleAr));
        $secondaryTitle = e($isArabic ? $this->titleEn : $this->titleAr);

        $primaryBody = $isArabic ? $this->bodyAr : ($this->bodyEn ?: $this->bodyAr);
        $secondaryBody = $isArabic ? $this->bodyEn : $this->bodyAr;

        $bodyHtml = $primaryBody
            ? '<p style="margin:0 0 10px;font-size:15px;line-height:1.7;color:#1e293b;">'.nl2br(e($primaryBody)).'</p>'
            : '';
        $secondaryBodyHtml = ($secondaryBody && $secondaryBody !== $primaryBody)
            ? '<p style="margin:0 0 16px;font-size:13px;line-height:1.6;color:#64748b;">'.nl2br(e($secondaryBody)).'</p>'
            : '';

        $greeting = $isArabic ? "مرحباً {$name}،" : "Hello {$name},";
        $ctaLabel = $isArabic ? 'عرض في المنظومة' : 'Open in Novixa WorkOS';
        $footerNote = $isArabic
            ? 'تم إرسال هذا التنبيه تلقائياً من منظومة Novixa WorkOS.'
            : 'This notification was sent automatically by Novixa WorkOS.';

        $html = <<<HTML
<!DOCTYPE html>
<html dir="{$dir}" lang="{$lang}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Tahoma,Arial,sans-serif;color:#0f172a;">
  <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:14px;padding:32px;border:1px solid #e2e8f0;">
    <div style="margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid #f1f5f9;">
      <span style="display:inline-block;background:#2563eb;color:#ffffff;font-weight:bold;padding:6px 12px;border-radius:8px;font-size:13px;">Novixa WorkOS</span>
    </div>
    <p style="margin:0 0 12px;font-size:14px;color:#475569;">{$greeting}</p>
    <h2 style="margin:0 0 8px;font-size:19px;line-height:1.45;color:#0f172a;">{$primaryTitle}</h2>
    <p style="margin:0 0 16px;font-size:13px;color:#64748b;">{$secondaryTitle}</p>
    {$bodyHtml}
    {$secondaryBodyHtml}
    <div style="margin-top:22px;">
      <a href="{$actionUrl}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;font-size:14px;">{$ctaLabel}</a>
    </div>
    <hr style="margin:26px 0 14px;border:none;border-top:1px solid #e2e8f0;">
    <p style="margin:0;font-size:12px;color:#64748b;">{$footerNote}</p>
  </div>
</body>
</html>
HTML;

        $plainTitle = $isArabic ? $this->titleAr : ($this->titleEn ?: $this->titleAr);
        $plainText = trim(implode("\n\n", array_filter([
            $isArabic ? "مرحباً {$this->recipient->name}،" : "Hello {$this->recipient->name},",
            $plainTitle,
            $primaryBody,
            "{$ctaLabel}: {$rawActionUrl}",
            $footerNote,
        ])));

        $this->withSymfonyMessage(function (Email $message) use ($plainText): void {
            $message->text($plainText);
        });

        return new Content(htmlString: $html);
    }
}
