<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A time-boxed iteration of a project. At most one sprint per project is active.
 *
 * @property int $id
 * @property int $project_id
 * @property int $number
 * @property string $name_ar
 * @property string|null $name_en
 * @property string|null $goal_ar
 * @property string|null $goal_en
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property string $status
 * @property Carbon|null $completed_at
 * @property-read Project $project
 * @property-read Collection<int, Task> $tasks
 *
 * @mixin \Eloquent
 */
class ProjectSprint extends Model
{
    public const STATUSES = ['planned', 'active', 'completed'];

    protected $attributes = ['status' => 'planned'];

    protected $fillable = [
        'project_id',
        'number',
        'name_ar',
        'name_en',
        'goal_ar',
        'goal_en',
        'start_date',
        'end_date',
        'status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'sprint_id');
    }
}
