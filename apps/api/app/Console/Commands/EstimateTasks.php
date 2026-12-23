<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Models\Task;
use App\Modules\Projects\Services\ProjectProgress;
use App\Modules\Work\Services\TaskEstimator;
use Illuminate\Console\Command;

/** Gives a weight to tasks created before weights existed. Safe to run on every deploy. */
class EstimateTasks extends Command
{
    protected $signature = 'workos:estimate-tasks';

    protected $description = 'Estimate main tasks that have no weight yet and refresh the progress of their projects';

    public function handle(TaskEstimator $estimator, ProjectProgress $progress): int
    {
        $tasks = Task::query()->whereNull('parent_id')->whereNull('points')->get();
        foreach ($tasks as $task) {
            $estimator->fill($task);
            $task->saveQuietly();
        }
        foreach (Project::query()->whereKey($tasks->pluck('project_id')->filter()->unique())->get() as $project) {
            $progress->refresh($project);
        }
        $this->info("Tasks estimated: {$tasks->count()}");

        return self::SUCCESS;
    }
}
