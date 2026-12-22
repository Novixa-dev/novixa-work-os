<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TeamInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public ?string $plainPassword = null,
        public ?string $invitedBy = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'دعوة للانضمام إلى Novixa WorkOS | Team Invitation',
        );
    }

    public function content(): Content
    {
        $loginUrl = rtrim((string) config('app.frontend_url', config('app.url', 'https://novixa-work-os.novixa.dev')), '/') . '/app/auth/login';

        $passwordLine = $this->plainPassword
            ? "<p><strong>كلمة المرور المؤقتة / Temporary Password:</strong> <code>{$this->plainPassword}</code></p>"
            : '<p>يمكنك تسجيل الدخول باستخدام كلمة المرور الخاصة بك.</p>';

        $inviterLine = $this->invitedBy
            ? "<p>تمت دعوتك بواسطة: <strong>{$this->invitedBy}</strong></p>"
            : '';

        $html = <<<HTML
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: Tahoma, Arial, sans-serif; background: #f8fafc; color: #0f172a; padding: 24px; }
    .card { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 32px; border: 1px solid #e2e8f0; }
    .btn { display: inline-block; background: #2563eb; color: #ffffff !important; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: bold; margin-top: 16px; }
    code { background: #f1f5f9; padding: 3px 8px; border-radius: 4px; font-size: 14px; }
  </style>
</head>
<body>
  <div class="card">
    <h2>مرحباً {$this->user->name} 👋</h2>
    <p>تم إنشاء حسابك في منصة <strong>Novixa WorkOS</strong> لإدارة المشاريع والمهام.</p>
    {$inviterLine}
    <p><strong>البريد الإلكتروني / Email:</strong> <code>{$this->user->email}</code></p>
    {$passwordLine}
    <p><strong>الدور / Role:</strong> {$this->user->role}</p>
    <a class="btn" href="{$loginUrl}">تسجيل الدخول إلى المنصة / Login to WorkOS</a>
    <hr style="margin: 24px 0; border: none; border-top: 1px solid #e2e8f0;">
    <p style="font-size: 12px; color: #64748b;">Novixa WorkOS — Engineered for Growth</p>
  </div>
</body>
</html>
HTML;

        return new Content(
            htmlString: $html,
        );
    }
}
