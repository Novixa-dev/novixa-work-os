<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A reusable list of phases and tasks for starting a project.
 *
 * @property int $id
 * @property string $name_ar
 * @property string|null $name_en
 * @property string|null $description_ar
 * @property list<array{title_ar: string, title_en?: string|null, tasks: list<array{title_ar: string, title_en?: string|null, type?: string|null, priority?: string|null, points?: int|null}>}> $phases
 * @property int|null $created_by
 */
class ProjectTemplate extends Model
{
    protected $fillable = ['name_ar', 'name_en', 'description_ar', 'phases', 'created_by'];

    protected function casts(): array
    {
        return ['phases' => 'array'];
    }
}
