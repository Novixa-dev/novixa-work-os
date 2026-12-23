<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Money in or out of a project. It is planned until `paid_on` is set.
 *
 * @property int $id
 * @property int $project_id
 * @property string $kind
 * @property string $title
 * @property int $amount_minor
 * @property Carbon|null $due_date
 * @property Carbon|null $paid_on
 * @property int|null $user_id
 * @property string|null $reference
 * @property string|null $note
 * @property int|null $created_by
 * @property-read Project $project
 * @property-read User|null $user
 */
class ProjectTransaction extends Model
{
    public const KINDS = ['client_payment', 'expense', 'payout'];

    protected $fillable = [
        'project_id', 'kind', 'title', 'amount_minor', 'due_date', 'paid_on', 'user_id', 'reference', 'note', 'created_by',
    ];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'due_date' => 'date', 'paid_on' => 'date'];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
