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

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl,
    ) {}

    public function envelope(): Envelope
    {
        $isArabic = ($this->user->locale ?? 'ar') === 'ar';
        $replyAddress = (string) config('mail.reply_to.address', 'info@novixa.dev');
        $replyName = (string) config('mail.reply_to.name', 'Novixa');

        return new Envelope(
            subject: $isArabic
                ? 'إعادة تعيين كلمة المرور — Novixa WorkOS'
                : 'Reset Your Password — Novixa WorkOS',
            replyTo: $replyAddress !== '' ? [new Address($replyAddress, $replyName)] : [],
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'Auto-Submitted' => 'auto-generated',
                'X-Auto-Response-Suppress' => 'OOF, AutoReply',
                'X-Entity-Ref-ID' => 'workos-reset-'.$this->user->id.'-'.Str::uuid()->toString(),
            ],
        );
    }

    public function content(): Content
    {
        $isArabic = ($this->user->locale ?? 'ar') === 'ar';

        return new Content(
            view: 'emails.password-reset',
            text: 'emails.password-reset-text',
            with: [
                'isArabic' => $isArabic,
                'dir' => $isArabic ? 'rtl' : 'ltr',
                'lang' => $isArabic ? 'ar' : 'en',
                'subjectText' => $isArabic ? 'إعادة تعيين كلمة المرور — Novixa WorkOS' : 'Reset Your Password — Novixa WorkOS',
                'preheader' => $isArabic
                    ? "مرحباً {$this->user->name}، استخدم الرابط الآمن لإعادة تعيين كلمة المرور."
                    : "Hi {$this->user->name}, use this secure link to reset your Novixa WorkOS password.",
                'user' => $this->user,
                'resetUrl' => $this->resetUrl,
            ],
        );
    }
}
