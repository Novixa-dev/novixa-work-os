<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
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
        $isArabic = ($this->user->locale ?? 'ar') === 'ar';

        return new Envelope(
            subject: $isArabic
                ? 'دعوة للانضمام إلى Novixa WorkOS'
                : 'Invitation to Novixa WorkOS',
            replyTo: [new Address('info@novixa.dev', 'Novixa')],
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
                'subjectText' => $isArabic ? 'دعوة للانضمام إلى Novixa WorkOS' : 'Invitation to Novixa WorkOS',
                'preheader' => $isArabic
                    ? "مرحباً {$this->user->name}، حسابك في Novixa WorkOS جاهز للدخول."
                    : "Hi {$this->user->name}, your Novixa WorkOS workspace account is ready.",
                'user' => $this->user,
                'plainPassword' => $this->plainPassword,
                'invitedBy' => $this->invitedBy,
                'roleLabel' => $roleLabel,
                'loginUrl' => $loginUrl,
            ],
        );
    }
}
