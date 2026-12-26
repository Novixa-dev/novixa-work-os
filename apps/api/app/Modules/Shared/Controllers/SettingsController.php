<?php

namespace App\Modules\Shared\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\WorkOsNotificationMail;
use App\Models\AuditLog;
use App\Models\WorkspaceSetting;
use App\Support\WorkRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SettingsController extends Controller
{
    public function getWorkspaceInfo(): JsonResponse
    {
        $info = WorkspaceSetting::get('workspace_info', [
            'name_ar' => 'نوڤيكسا للبرمجيات والحلول الرقمية',
            'name_en' => 'Novixa Software & Digital Solutions',
            'tagline_ar' => 'نبني التقنية التي تجعل أعمالك أقوى',
            'tagline_en' => 'Engineered for Growth',
            'website' => 'https://novixa.dev/ar',
            'email' => 'info@novixa.dev',
            'phone' => '+967 776 248 526',
            'default_currency' => 'USD',
            'default_timezone' => 'Asia/Riyadh',
        ]);

        return response()->json([
            'settings' => $info,
        ]);
    }

    public function workRules(Request $request): JsonResponse
    {
        abort_if($request->user()->isGuest(), 403);

        return response()->json(['rules' => WorkRules::all()]);
    }

    public function updateWorkRules(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'hours_per_point' => ['required', 'numeric', 'min:0.5', 'max:40'],
            'daily_hours' => ['required', 'numeric', 'min:1', 'max:24'],
            'auto_estimate' => ['required', 'boolean'],
            'auto_sprints' => ['required', 'boolean'],
            'auto_milestones' => ['required', 'boolean'],
        ]);
        WorkRules::save($validated);
        AuditLog::log('settings.work_rules_updated', null, $validated);

        return response()->json(['message' => 'تم حفظ قواعد العمل / Work rules saved', 'rules' => WorkRules::all()]);
    }

    public function updateWorkspaceInfo(Request $request): JsonResponse
    {
        if (! $request->user()->isAdmin()) {
            return response()->json(['message' => 'غير مصرح'], 403);
        }

        $validated = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'tagline_ar' => ['nullable', 'string', 'max:255'],
            'tagline_en' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'default_currency' => ['required', 'string', 'max:3'],
            'default_timezone' => ['required', 'string', 'max:50'],
        ]);

        WorkspaceSetting::set('workspace_info', $validated);

        AuditLog::log('settings.workspace_updated', null, $validated);

        return response()->json([
            'message' => 'تم تحديث إعدادات المنظومة بنجاح',
            'settings' => $validated,
        ]);
    }

    public function mailStatus(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $mailer = (string) config('mail.default', 'log');
        $host = (string) config("mail.mailers.{$mailer}.host", '');
        $port = config("mail.mailers.{$mailer}.port");
        $from = (string) config('mail.from.address', '');
        $replyTo = (string) config('mail.reply_to.address', '');
        $ehloDomain = (string) config('mail.mailers.smtp.local_domain', '');

        $validFrom = $from !== '' && $from !== 'hello@example.com';
        $apiMailers = ['resend', 'postmark', 'ses', 'ses-v2', 'mailgun'];
        $configured = $validFrom && (
            in_array($mailer, $apiMailers, true)
            || ($mailer === 'smtp' && $host !== '' && $host !== '127.0.0.1')
        );

        return response()->json([
            'mailer' => $mailer,
            'host' => $host,
            'port' => $port,
            'from_address' => $from,
            'reply_to' => $replyTo,
            'ehlo_domain' => $ehloDomain,
            'configured' => $configured,
        ]);
    }

    public function sendTestEmail(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $targetEmail = $validated['email'] ?? $request->user()->email;

        try {
            Mail::to($targetEmail)->sendNow(new WorkOsNotificationMail(
                $request->user(),
                'system.test_email',
                'رسالة اختبار البريد الإلكتروني',
                'Test Email from Novixa WorkOS',
                'تم إرسال هذه الرسالة بنجاح للتحقق من إعدادات خادم البريد SMTP.',
                'This test email confirms that your SMTP mail configuration is working properly.',
                '/settings',
            ));

            AuditLog::log('settings.test_email_sent', null, ['to' => $targetEmail]);

            return response()->json([
                'message' => 'تم إرسال رسالة الاختبار بنجاح / Test email sent successfully',
                'email' => $targetEmail,
                'mailer' => config('mail.default'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Test email failed', [
                'to' => $targetEmail,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'فشل إرسال رسالة الاختبار / Failed to send test email',
                'email' => $targetEmail,
                'mailer' => config('mail.default'),
                'error' => $e->getMessage(),
            ], 422);
        }
    }
}
