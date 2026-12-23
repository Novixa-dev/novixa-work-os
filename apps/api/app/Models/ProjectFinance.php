<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The money agreement of one project: contract value and how its income is shared.
 *
 * @property int $id
 * @property int $project_id
 * @property string $currency
 * @property int $contract_minor
 * @property string $company_share_mode
 * @property numeric|null $company_share_percent
 * @property string $team_split
 * @property-read Project $project
 */
class ProjectFinance extends Model
{
    /** All of these have two decimals, so 1.00 is always 100 minor units. */
    public const CURRENCIES = ['USD', 'SAR', 'YER', 'AED', 'EUR'];

    protected $attributes = [
        'currency' => 'USD',
        'contract_minor' => 0,
        'company_share_mode' => 'equal_member',
        'team_split' => 'effort',
    ];

    protected $fillable = ['project_id', 'currency', 'contract_minor', 'company_share_mode', 'company_share_percent', 'team_split'];

    protected function casts(): array
    {
        return ['contract_minor' => 'integer', 'company_share_percent' => 'decimal:2'];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
