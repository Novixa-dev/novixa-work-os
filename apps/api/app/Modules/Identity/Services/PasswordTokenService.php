<?php

namespace App\Modules\Identity\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class PasswordTokenService
{
    public const PURPOSE_SETUP = 'setup';

    public const PURPOSE_RESET = 'reset';

    /**
     * Issue a new cryptographically secure, single-use token (stored hashed in DB).
     * Returns the raw token to embed in the emailed link.
     */
    public function issue(User $user, string $purpose = self::PURPOSE_RESET): string
    {
        $plainToken = bin2hex(random_bytes(32));
        $now = Carbon::now();
        $expiresAt = $purpose === self::PURPOSE_SETUP
            ? $now->copy()->addHours(48)
            : $now->copy()->addMinutes(60);

        $email = strtolower(trim($user->email));

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($plainToken),
                'purpose' => $purpose,
                'created_at' => $now,
                'expires_at' => $expiresAt,
            ],
        );

        return $plainToken;
    }

    /**
     * Build the frontend URL for account setup or password reset.
     */
    public function buildUrl(string $email, string $plainToken, string $purpose = self::PURPOSE_RESET): string
    {
        $baseUrl = rtrim((string) config('app.frontend_url', config('app.url', 'https://novixa-work-os.novixa.dev')), '/');
        $basePath = '/'.trim((string) config('app.frontend_base_path', '/app'), '/');
        if ($basePath === '/') {
            $basePath = '';
        }

        $route = $purpose === self::PURPOSE_SETUP ? '/auth/setup-password' : '/auth/reset-password';

        return $baseUrl.$basePath.$route.'?'.http_build_query([
            'token' => $plainToken,
            'email' => strtolower(trim($email)),
        ]);
    }

    /**
     * Verify a raw token against the hashed record in DB.
     *
     * @return array{valid: bool, reason?: string, purpose?: string, user?: User}
     */
    public function verify(string $email, string $plainToken): array
    {
        $normalized = strtolower(trim($email));
        $record = DB::table('password_reset_tokens')->where('email', $normalized)->first();

        if (! $record) {
            return ['valid' => false, 'reason' => 'invalid'];
        }

        $purpose = (string) ($record->purpose ?? self::PURPOSE_RESET);
        $expiresAt = $record->expires_at
            ? Carbon::parse($record->expires_at)
            : Carbon::parse($record->created_at)->addMinutes($purpose === self::PURPOSE_SETUP ? 48 * 60 : 60);

        if ($expiresAt->isPast()) {
            $this->consume($normalized);

            return ['valid' => false, 'reason' => 'expired'];
        }

        if (! Hash::check($plainToken, (string) $record->token)) {
            return ['valid' => false, 'reason' => 'invalid'];
        }

        $user = User::whereRaw('LOWER(email) = ?', [$normalized])->first();

        if (! $user || ! $user->is_active) {
            return ['valid' => false, 'reason' => 'inactive'];
        }

        return [
            'valid' => true,
            'purpose' => $purpose,
            'user' => $user,
        ];
    }

    /**
     * Delete the token so it can never be reused.
     */
    public function consume(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', strtolower(trim($email)))->delete();
    }
}
