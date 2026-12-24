<?php

namespace App\Modules\CompanyVault\Requests;

use App\Models\CompanyAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompanyAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $isCreating = $this->isMethod('POST');
        $req = $isCreating ? ['required'] : ['sometimes', 'required'];

        return [
            'title' => [...$req, 'string', 'max:255'],
            'category' => [...$req, 'string', Rule::in(CompanyAccount::CATEGORIES)],
            'platform' => ['nullable', 'string', 'max:100'],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'handle' => ['nullable', 'string', 'max:255'],
            'login_identifier' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:2000'],
            'ssh_key' => ['nullable', 'string', 'max:16000'],
            'recovery_codes' => ['nullable', 'string', 'max:8000'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'plans' => ['nullable', 'string', 'max:20000'],
            'visibility' => ['sometimes', 'required', 'string', Rule::in(CompanyAccount::VISIBILITIES)],
            'status' => ['sometimes', 'required', 'string', Rule::in(CompanyAccount::STATUSES)],
            'billing_cycle' => ['nullable', 'string', Rule::in(CompanyAccount::BILLING_CYCLES)],
            'cost_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'cost_currency' => ['nullable', 'string', 'size:3'],
            'expires_at' => ['nullable', 'date'],
            'remind_at' => ['nullable', 'date'],
            'remind_days_before' => ['nullable', 'integer', 'min:0', 'max:365'],
            'reminder_note' => ['nullable', 'string', 'max:500'],
            'auto_renew' => ['sometimes', 'boolean'],
            'is_pinned' => ['sometimes', 'boolean'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
