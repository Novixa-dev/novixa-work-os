<?php

namespace App\Modules\Work\Requests;

use App\Models\ProjectMilestone;
use App\Models\ProjectSprint;
use App\Models\Task;
use Illuminate\Validation\Validator;

/**
 * A task's sprint and milestone must belong to the task's own project.
 */
trait ValidatesProjectPlacement
{
    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $task = $this->route('task');
            $projectId = $this->has('project_id')
                ? $this->input('project_id')
                : ($task instanceof Task ? $task->project_id : null);

            foreach (['sprint_id' => ProjectSprint::class, 'milestone_id' => ProjectMilestone::class] as $field => $model) {
                $id = $this->input($field);
                if ($id === null || $validator->errors()->has($field) || $validator->errors()->has('project_id')) {
                    continue;
                }
                if (! $model::whereKey($id)->where('project_id', $projectId)->exists()) {
                    $validator->errors()->add($field, 'يجب أن يتبع نفس مشروع المهمة / Must belong to the same project as the task');
                }
            }
        }];
    }
}
