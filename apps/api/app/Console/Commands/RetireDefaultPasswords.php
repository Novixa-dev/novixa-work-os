<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Accounts must not keep a password that is published in this repository. Replaces it with a random one
 * and signs those accounts out; an owner then sets a new password from the Team page or workos:user-set.
 */
class RetireDefaultPasswords extends Command
{
    protected $signature = 'workos:retire-default-passwords';

    protected $description = 'Replace published development passwords with random ones and revoke their sessions.';

    /** Passwords used by the development seeders. */
    private const PUBLISHED = ['password123'];

    public function handle(): int
    {
        [$exposed, $safe] = User::all()->partition(
            fn (User $user) => collect(self::PUBLISHED)->contains(fn (string $p) => Hash::check($p, $user->password))
        );

        if ($exposed->isEmpty()) {
            $this->info('No account uses a published password.');

            return self::SUCCESS;
        }

        // Without a safe owner nobody could sign in to hand out new passwords.
        if (! $safe->contains(fn (User $user) => $user->isOwner() && $user->is_active)) {
            $this->error('Every active owner still uses a published password. Run workos:user-set for one owner, then retry.');

            return self::FAILURE;
        }

        foreach ($exposed as $user) {
            DB::transaction(function () use ($user) {
                $user->forceFill(['password' => Hash::make(Str::password(32)), 'remember_token' => null])->save();
                $user->tokens()->delete();
                AuditLog::log('user.password_retired', $user);
            });
            $this->line("✔ {$user->email}: password retired, sessions revoked.");
        }

        return self::SUCCESS;
    }
}
