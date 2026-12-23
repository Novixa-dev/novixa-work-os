<?php

namespace App\Modules\Projects\Services;

use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Models\User;
use App\Modules\Work\Services\TaskEstimator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProjectTemplates
{
    public function __construct(private readonly TaskEstimator $estimator, private readonly ProjectProgress $progress) {}

    /**
     * Adds the template's phases as milestones and its tasks to the project. When the project has a start and a
     * due date, each phase gets a deadline in proportion to its weight.
     *
     * @return int the number of tasks created
     */
    public function apply(ProjectTemplate $template, Project $project, User $actor): int
    {
        return DB::transaction(function () use ($template, $project, $actor) {
            $drafts = collect($template->phases)->map(fn (array $phase) => [
                'phase' => $phase,
                'tasks' => collect($phase['tasks'])->map(function (array $row) {
                    $task = new Task([
                        'title_ar' => $row['title_ar'], 'title_en' => $row['title_en'] ?? null,
                        'type' => $row['type'] ?? null, 'points' => $row['points'] ?? null, 'priority' => $row['priority'] ?? 'medium',
                    ]);
                    $this->estimator->fill($task);

                    return $task;
                }),
            ]);

            $total = max(1, $drafts->sum(fn (array $d) => $d['tasks']->sum('points')));
            $order = (int) $project->tasks()->max('kanban_order');
            $running = 0;
            $created = 0;

            Task::withoutEvents(function () use ($drafts, $project, $actor, $total, &$order, &$running, &$created) {
                foreach ($drafts as ['phase' => $phase, 'tasks' => $tasks]) {
                    $running += $tasks->sum('points');
                    $due = $this->deadline($project->start_date, $project->due_date, $running / $total);
                    $milestone = $project->milestones()->create([
                        'title_ar' => $phase['title_ar'], 'title_en' => $phase['title_en'] ?? null, 'due_date' => $due,
                    ]);
                    foreach ($tasks as $task) {
                        $task->fill([
                            'code' => Task::nextCode(), 'project_id' => $project->id, 'product_id' => $project->product_id, 'client_id' => $project->client_id,
                            'milestone_id' => $milestone->id, 'reporter_id' => $actor->id, 'status' => 'todo', 'due_date' => $due, 'kanban_order' => ++$order,
                        ])->save();
                        $created++;
                    }
                }
            });
            $this->progress->refresh($project);

            return $created;
        });
    }

    /** Turns a project's milestones and tasks into a new template, without people, dates or descriptions. */
    public function fromProject(Project $project, string $nameAr, ?string $nameEn, User $actor): ProjectTemplate
    {
        $tasks = $project->tasks()->whereNull('parent_id')->where('status', '!=', 'cancelled')->orderBy('kanban_order')->orderBy('id')->get()->groupBy('milestone_id');
        $rows = fn ($group) => $group->map(fn (Task $t) => $t->only(['title_ar', 'title_en', 'type', 'priority', 'points']))->values()->all();

        $phases = $project->milestones()->get()->filter(fn ($m) => $tasks->has($m->id))
            ->map(fn ($m) => ['title_ar' => $m->title_ar, 'title_en' => $m->title_en, 'tasks' => $rows($tasks[$m->id])])->values()->all();
        if ($tasks->has('')) {
            $phases[] = ['title_ar' => 'مهام عامة', 'title_en' => 'General tasks', 'tasks' => $rows($tasks[''])];
        }

        return ProjectTemplate::create(['name_ar' => $nameAr, 'name_en' => $nameEn, 'phases' => $phases, 'created_by' => $actor->id]);
    }

    private function deadline(?Carbon $start, ?Carbon $end, float $share): ?string
    {
        if ($start === null || $end === null) {
            return null;
        }

        return $start->copy()->addDays((int) round($start->diffInDays($end) * $share))->format('Y-m-d');
    }
}
