<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $code
 * @property string $name_ar
 * @property string|null $name_en
 * @property string|null $description_ar
 * @property string|null $description_en
 * @property string $type
 * @property string $status
 * @property string $priority
 * @property int|null $lead_id
 * @property int|null $product_id
 * @property int|null $client_id
 * @property Carbon|null $start_date
 * @property Carbon|null $due_date
 * @property bool $is_focused
 * @property int $sort_order
 * @property int $progress_percentage
 * @property-read ProjectFinance|null $finance
 * @property Carbon|null $archived_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Client|null $client
 * @property-read User|null $lead
 * @property-read Collection<int, User> $members
 * @property-read int|null $members_count
 * @property-read Collection<int, ProjectMilestone> $milestones
 * @property-read int|null $milestones_count
 * @property-read Product|null $product
 * @property-read Collection<int, ProjectSprint> $sprints
 * @property-read Collection<int, ProjectLink> $links
 * @property-read Collection<int, ProjectNote> $notes
 * @property-read Collection<int, ProjectReport> $reports
 * @property-read Collection<int, Task> $tasks
 * @property-read int|null $tasks_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereArchivedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereClientId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereDescriptionAr($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereDescriptionEn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereDueDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereLeadId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereNameAr($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereNameEn($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project wherePriority($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereProductId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereProgressPercentage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereStartDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Project whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class Project extends Model
{
    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'description_ar',
        'description_en',
        'type',
        'status',
        'priority',
        'is_focused',
        'sort_order',
        'lead_id',
        'product_id',
        'client_id',
        'start_date',
        'due_date',
        'progress_percentage',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_date' => 'date',
            'progress_percentage' => 'integer',
            'is_focused' => 'boolean',
            'sort_order' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_id');
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot('role', 'joined_at');
    }

    /** @return HasMany<ProjectLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(ProjectLink::class)->latest();
    }

    /** @return HasMany<ProjectNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(ProjectNote::class)->orderByDesc('is_pinned')->latest();
    }

    /** @return HasMany<ProjectReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(ProjectReport::class)->latest();
    }

    /** @return HasMany<ProjectMilestone, $this> */
    public function milestones(): HasMany
    {
        // Undated milestones last, on every database.
        return $this->hasMany(ProjectMilestone::class)->orderByRaw('due_date IS NULL')->orderBy('due_date')->orderBy('id');
    }

    /** @return HasMany<ProjectSprint, $this> */
    public function sprints(): HasMany
    {
        return $this->hasMany(ProjectSprint::class)->orderBy('number');
    }

    /**
     * Rows this user may see, mirroring ProjectPolicy::view.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isGuest()) {
            $query->whereHas('members', fn (Builder $m) => $m->where('users.id', $user->id));
        }
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** @return HasOne<ProjectFinance, $this> */
    public function finance(): HasOne
    {
        return $this->hasOne(ProjectFinance::class);
    }

    /** @return HasMany<ProjectTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(ProjectTransaction::class)->orderByRaw('COALESCE(paid_on, due_date) DESC')->orderByDesc('id');
    }

    /** Done weight over planned weight: finishing a big task moves the project more than a small one. */
    public function recalculateProgress(): int
    {
        // Cancelled work is no longer part of the plan, so it must not hold progress below 100%.
        $weight = fn (Builder|HasMany $query): int => (int) $query->sum(DB::raw('COALESCE(points, 1)'));
        $total = $weight($this->tasks()->whereNull('parent_id')->where('status', '!=', 'cancelled'));
        $done = $weight($this->tasks()->whereNull('parent_id')->where('status', 'done'));
        // Rounded down while work is left, so 100% always means finished.
        $percentage = $total === 0 ? 0 : ($done === $total ? 100 : min(99, (int) round($done / $total * 100)));

        $this->update(['progress_percentage' => $percentage]);

        return $percentage;
    }
}
