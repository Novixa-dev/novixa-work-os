<?php

namespace App\Modules\CompanyVault\Resources;

use App\Models\CompanyAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CompanyAccount */
class CompanyAccountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $daysUntilExpiry = $this->expires_at
            ? (int) now()->startOfDay()->diffInDays($this->expires_at->startOfDay(), false)
            : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'platform' => $this->platform,
            'url' => $this->url,
            'handle' => $this->handle,
            'login_identifier' => $this->login_identifier,
            'has_password' => $this->hasPassword(),
            'has_ssh_key' => $this->hasSshKey(),
            'has_recovery_codes' => $this->hasRecoveryCodes(),
            'notes' => $this->notes,
            'plans' => $this->plans,
            'visibility' => $this->visibility,
            'status' => $this->status,
            'billing_cycle' => $this->billing_cycle,
            'cost_amount' => $this->cost_amount !== null ? (float) $this->cost_amount : null,
            'cost_currency' => $this->cost_currency,
            'expires_at' => $this->expires_at?->toDateString(),
            'days_until_expiry' => $daysUntilExpiry,
            'remind_at' => $this->remind_at?->toDateString(),
            'remind_days_before' => $this->remind_days_before,
            'reminder_note' => $this->reminder_note,
            'auto_renew' => $this->auto_renew,
            'is_pinned' => $this->is_pinned,
            'owner' => $this->whenLoaded('owner', fn () => $this->owner ? [
                'id' => $this->owner->id,
                'name' => $this->owner->name,
                'email' => $this->owner->email,
            ] : null),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator ? [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
