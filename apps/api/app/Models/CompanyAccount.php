<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Company Vault entry: social media accounts, VPS/servers, SSH keys, emails,
 * domains/subscriptions, plans/ideas, notes, and renewal reminders.
 *
 * @property int $id
 * @property string $title
 * @property string $category
 * @property string|null $platform
 * @property string|null $url
 * @property string|null $handle
 * @property string|null $login_identifier
 * @property string|null $password
 * @property string|null $ssh_key
 * @property string|null $recovery_codes
 * @property string|null $notes
 * @property string|null $plans
 * @property string $visibility
 * @property string $status
 * @property string|null $billing_cycle
 * @property string|null $cost_amount
 * @property string $cost_currency
 * @property Carbon|null $expires_at
 * @property Carbon|null $remind_at
 * @property int $remind_days_before
 * @property string|null $reminder_note
 * @property bool $auto_renew
 * @property bool $is_pinned
 * @property int|null $owner_id
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class CompanyAccount extends Model
{
    public const CATEGORIES = [
        'social_media',
        'server_vps',
        'email',
        'domain_hosting',
        'subscription',
        'plan_idea',
        'note',
        'other',
    ];

    public const VISIBILITIES = [
        'admins_only',
        'managers',
        'team',
    ];

    public const STATUSES = [
        'active',
        'expiring_soon',
        'expired',
        'paused',
        'archived',
    ];

    public const BILLING_CYCLES = [
        'monthly',
        'quarterly',
        'yearly',
        'one_time',
        'free',
        'custom',
    ];

    protected $fillable = [
        'title',
        'category',
        'platform',
        'url',
        'handle',
        'login_identifier',
        'password',
        'ssh_key',
        'recovery_codes',
        'notes',
        'plans',
        'visibility',
        'status',
        'billing_cycle',
        'cost_amount',
        'cost_currency',
        'expires_at',
        'remind_at',
        'remind_days_before',
        'reminder_note',
        'auto_renew',
        'is_pinned',
        'owner_id',
        'created_by',
        'updated_by',
    ];

    /** Never serialised directly; read through the audited reveal endpoint. */
    protected $hidden = [
        'password',
        'ssh_key',
        'recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'ssh_key' => 'encrypted',
            'recovery_codes' => 'encrypted',
            'cost_amount' => 'decimal:2',
            'expires_at' => 'date',
            'remind_at' => 'date',
            'remind_days_before' => 'integer',
            'auto_renew' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }

    /** @param Builder<CompanyAccount> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isGuest()) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($user->isAdmin()) {
            return;
        }

        if ($user->isManager()) {
            $query->whereIn('visibility', ['managers', 'team']);

            return;
        }

        $query->where('visibility', 'team');
    }

    public function hasPassword(): bool
    {
        return $this->getRawOriginal('password') !== null && $this->getRawOriginal('password') !== '';
    }

    public function hasSshKey(): bool
    {
        return $this->getRawOriginal('ssh_key') !== null && $this->getRawOriginal('ssh_key') !== '';
    }

    public function hasRecoveryCodes(): bool
    {
        return $this->getRawOriginal('recovery_codes') !== null && $this->getRawOriginal('recovery_codes') !== '';
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
