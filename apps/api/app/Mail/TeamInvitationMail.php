<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class TeamInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public ?string $setupUrl = null,
        public ?string $invitedBy = null,
    ) {}

    public function envelope(): Envelope
    {
        $isArabic = ($this->user->locale ?? 'ar') === 'ar';
        $replyAddress = (string) config('mail.reply_to.address', 'info@novixa.dev');
        $replyName = (string) config('mail.reply_to.name', 'Novixa');

        return new Envelope(
            subject: $isArabic
                ? 'دعوة لتفعيل حسابك في Novixa WorkOS'
                : 'Activate Your Novixa WorkOS Account',
            replyTo: $replyAddress !== '' ? [new Address($replyAddress, $replyName)] : [],
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'Auto-Submitted' => 'auto-generated',
                'X-Auto-Response-Suppress' => 'OOF, AutoReply',
                'X-Entity-Ref-ID' => 'workos-invite-'.$this->user->id.'-'.Str::uuid()->toString(),
            ],
        );
    }

    public function content(): Content
    {
        $baseUrl = rtrim((string) config('app.frontend_url', config('app.url', 'https://novixa-work-os.novixa.dev')), '/');
        $basePath = '/'.trim((string) config('app.frontend_base_path', '/app'), '/');
        if ($basePath === '/') {
            $basePath = '';
        }
        $loginUrl = $baseUrl.$basePath.'/auth/login';
        $actionUrl = $this->setupUrl ?: $loginUrl;
        $hasSetupLink = $this->setupUrl !== null && $this->setupUrl !== '';

        $isArabic = ($this->user->locale ?? 'ar') === 'ar';
        $roleLabels = [
            'owner' => $isArabic ? 'المالك (Owner)' : 'Owner',
            'admin' => $isArabic ? 'مدير النظام (Admin)' : 'Admin',
            'manager' => $isArabic ? 'مدير مشاريع (Manager)' : 'Manager',
            'member' => $isArabic ? 'عضو فريق (Member)' : 'Member',
            'guest' => $isArabic ? 'ضيف (Guest)' : 'Guest',
        ];
        $roleLabel = $roleLabels[$this->user->role] ?? $this->user->role;

        return new Content(
            view: 'emails.team-invitation',
            text: 'emails.team-invitation-text',
            with: [
                'isArabic' => $isArabic,
                'dir' => $isArabic ? 'rtl' : 'ltr',
                'lang' => $isArabic ? 'ar' : 'en',
                'subjectText' => $isArabic ? 'دعوة لتفعيل حسابك في Novixa WorkOS' : 'Activate Your Novixa WorkOS Account',
                'preheader' => $isArabic
                    ? "مرحباً {$this->user->name}، اضغط على الرابط الآمن لإعداد كلمة المرور وتفعيل حسابك في Novixa WorkOS."
                    : "Hi {$this->user->name}, click the secure link to set your password and activate your Novixa WorkOS account.",
                'user' => $this->user,
                'invitedBy' => $this->invitedBy,
                'roleLabel' => $roleLabel,
                'actionUrl' => $actionUrl,
                'loginUrl' => $loginUrl,
                'hasSetupLink' => $hasSetupLink,
            ],
        );
    }
}
