<?php

namespace App\Modules\Identity\Controllers;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetMail;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Identity\Requests\LoginRequest;
use App\Modules\Identity\Resources\UserResource;
use App\Modules\Identity\Services\PasswordTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $throttleKey = 'login|'.$request->ip().'|'.strtolower($request->input('email'));

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => [__('auth.throttle', ['seconds' => $seconds])],
            ])->status(429);
        }

        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials)) {
            RateLimiter::hit($throttleKey, 60);

            AuditLog::log('auth.failed', null, [
                'email' => $request->input('email'),
                'reason' => 'invalid_credentials',
            ]);

            throw ValidationException::withMessages([
                'email' => ['البريد الإلكتروني أو كلمة المرور غير صحيحة / Invalid credentials.'],
            ]);
        }

        RateLimiter::clear($throttleKey);

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'message' => 'الحساب معطل حالياً. يرجى مراجعة إدارة النظام / Your account is inactive.',
            ], 403);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        // Create Sanctum personal token for SPA / API client
        $token = $user->createToken('workos_session')->plainTextToken;

        AuditLog::log('auth.login', $user, [
            'ip' => $request->ip(),
        ], $user->id);

        return response()->json([
            'message' => 'تم تسجيل الدخول بنجاح / Successfully logged in',
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }

    public function forgotPassword(Request $request, PasswordTokenService $tokens): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user && $user->is_active) {
            $plainToken = $tokens->issue($user, PasswordTokenService::PURPOSE_RESET);
            $resetUrl = $tokens->buildUrl($user->email, $plainToken, PasswordTokenService::PURPOSE_RESET);

            try {
                Mail::to($user->email)->send(new PasswordResetMail($user, $resetUrl));
            } catch (\Throwable $e) {
                Log::warning('Failed to send password reset email', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]);
            }

            AuditLog::log('auth.password_reset_requested', $user, [
                'ip' => $request->ip(),
            ], $user->id);
        }

        // Always return a generic success response to prevent account enumeration.
        return response()->json([
            'message' => 'إذا كان البريد الإلكتروني مسجلاً لدينا، فقد أرسلنا رابط إعادة تعيين كلمة المرور / If your email is registered, we have sent a password reset link.',
        ]);
    }

    public function verifyPasswordToken(Request $request, PasswordTokenService $tokens): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'token' => ['required', 'string', 'min:16', 'max:255'],
        ]);

        $result = $tokens->verify($validated['email'], $validated['token']);

        if (! $result['valid']) {
            $reason = $result['reason'] ?? 'invalid';
            $message = match ($reason) {
                'expired' => 'انتهت صلاحية هذا الرابط. يرجى طلب رابط جديد / This link has expired. Please request a new one.',
                'inactive' => 'هذا الحساب معطل حالياً / This account is currently inactive.',
                default => 'هذا الرابط غير صالح أو تم استخدامه مسبقاً / This link is invalid or has already been used.',
            };

            return response()->json([
                'valid' => false,
                'reason' => $reason,
                'message' => $message,
            ], 422);
        }

        /** @var User $user */
        $user = $result['user'];

        return response()->json([
            'valid' => true,
            'purpose' => $result['purpose'],
            'is_first_time' => $result['purpose'] === PasswordTokenService::PURPOSE_SETUP || $user->email_verified_at === null,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function completePassword(Request $request, PasswordTokenService $tokens): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'token' => ['required', 'string', 'min:16', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $result = $tokens->verify($validated['email'], $validated['token']);

        if (! $result['valid']) {
            $reason = $result['reason'] ?? 'invalid';
            $message = $reason === 'expired'
                ? 'انتهت صلاحية هذا الرابط. يرجى طلب رابط جديد / This link has expired. Please request a new one.'
                : 'هذا الرابط غير صالح أو تم استخدامه مسبقاً / This link is invalid or has already been used.';

            return response()->json([
                'message' => $message,
                'reason' => $reason,
            ], 422);
        }

        /** @var User $user */
        $user = $result['user'];
        $purpose = $result['purpose'] ?? PasswordTokenService::PURPOSE_RESET;

        $authToken = DB::transaction(function () use ($user, $validated, $tokens, $purpose, $request): string {
            $user->password = Hash::make($validated['password']);
            if ($user->email_verified_at === null) {
                $user->email_verified_at = now();
            }
            $user->save();

            // Revoke all previous sessions/tokens on password setup/reset
            $user->tokens()->delete();
            $tokens->consume($user->email);

            $plainAuthToken = $user->createToken('workos_session')->plainTextToken;

            AuditLog::log(
                $purpose === PasswordTokenService::PURPOSE_SETUP ? 'auth.account_activated' : 'auth.password_reset',
                $user,
                ['ip' => $request->ip()],
                $user->id,
            );

            return $plainAuthToken;
        });

        return response()->json([
            'message' => $purpose === PasswordTokenService::PURPOSE_SETUP
                ? 'تم تفعيل حسابك وتعيين كلمة المرور بنجاح / Account activated and password set successfully'
                : 'تم إعادة تعيين كلمة المرور بنجاح / Password reset successfully',
            'user' => new UserResource($user),
            'token' => $authToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user) {
            AuditLog::log('auth.logout', $user, [], $user->id);
            // Revoke current token
            $user->currentAccessToken()->delete();
        }

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'تم تسجيل الخروج بنجاح / Successfully logged out',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'locale' => ['nullable', 'in:ar,en'],
            'timezone' => ['nullable', 'string', 'max:50'],
            'theme' => ['nullable', 'in:dark,light,system'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'current_password' => ['nullable', 'required_with:new_password', 'string'],
            'new_password' => ['nullable', 'string', Password::min(10)->mixedCase()->numbers()],
        ]);

        if (! empty($validated['new_password'])) {
            if (! Hash::check($validated['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['كلمة المرور الحالية غير صحيحة / Current password is incorrect.'],
                ]);
            }
            $user->password = Hash::make($validated['new_password']);
            // Invalidate every other session token after a password change
            $user->tokens()->where('id', '!=', $user->currentAccessToken()->id ?? 0)->delete();
        }

        if (isset($validated['locale'])) {
            $user->locale = $validated['locale'];
        }
        if (isset($validated['timezone'])) {
            $user->timezone = $validated['timezone'];
        }
        if (isset($validated['theme'])) {
            $user->theme = $validated['theme'];
        }
        if (isset($validated['name'])) {
            $user->name = $validated['name'];
        }
        if (isset($validated['phone'])) {
            $user->phone = $validated['phone'];
        }

        $user->save();

        AuditLog::log('user.update_preferences', $user, [
            'updated_fields' => array_keys($validated),
        ], $user->id);

        return response()->json([
            'message' => 'تم تحديث التفضيلات بنجاح / Preferences updated successfully',
            'user' => new UserResource($user),
        ]);
    }
}
