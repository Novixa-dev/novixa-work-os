<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Time one person spent on a task. A task's actual_hours is always the sum of its entries.
 *
 * @property int $id
 * @property int $task_id
 * @property int $user_id
 * @property int $minutes
 * @property Carbon $spent_on
 * @property string|null $note
 * @property-read Task $task
 * @property-read User $user
 */
class TaskTimeEntry extends Model
{
    protected $fillable = ['task_id', 'user_id', 'minutes', 'spent_on', 'note'];

    protected function casts(): array
    {
        return ['minutes' => 'integer', 'spent_on' => 'date'];
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
