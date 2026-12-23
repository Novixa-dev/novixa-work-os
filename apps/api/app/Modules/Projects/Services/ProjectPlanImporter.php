<?php

namespace App\Modules\Projects\Services;

use App\Models\Product;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Modules\Work\Services\TaskEstimator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns a plan file into a project with its milestones, sprints, tasks, links and notes.
 *
 * Importing is additive: whatever already exists (matched by code, number, title or URL) is left exactly
 * as the team edited it, so the same file can be re-imported after new items are added to it.
 */
class ProjectPlanImporter
{
    public function __construct(private readonly TaskEstimator $estimator, private readonly ProjectProgress $progress) {}

    /**
     * @param  array<string, mixed>  $plan  validated by ProjectImportRequest
     * @return array{project: Project, created: array<string, int>}
     */
    public function import(array $plan, User $actor): array
    {
        return DB::transaction(function () use ($plan, $actor) {
            $created = ['milestones' => 0, 'sprints' => 0, 'tasks' => 0, 'links' => 0, 'notes' => 0];

            $product = isset($plan['product'])
                ? Product::firstOrCreate(
                    ['slug' => $plan['product']['slug']],
                    $this->filled($plan['product']) + ['owner_id' => $actor->id, 'lifecycle_status' => 'in_development']
                )
                : null;

            $project = Project::firstOrCreate(
                ['code' => $plan['project']['code']],
                $this->filled($plan['project']) + [
                    'lead_id' => $actor->id,
                    'product_id' => $product?->id,
                    'status' => 'planning',
                    'priority' => 'medium',
                ]
            );
            if ($project->wasRecentlyCreated) {
                $project->members()->attach($actor->id, ['role' => 'lead']);
            }

            $milestoneIds = [];
            foreach ($plan['milestones'] ?? [] as $row) {
                $milestone = $project->milestones()->firstOrCreate(
                    ['title_ar' => $row['title_ar']],
                    $this->filled($row, except: ['key']) + $this->completedAt($row)
                );
                $milestoneIds[$row['key']] = $milestone->id;
                $created['milestones'] += (int) $milestone->wasRecentlyCreated;
            }

            $sprintIds = [];
            foreach ($plan['sprints'] ?? [] as $row) {
                $sprint = $project->sprints()->firstOrCreate(
                    ['number' => $row['number']],
                    $this->filled($row) + $this->completedAt($row)
                );
                $sprintIds[$row['number']] = $sprint->id;
                $created['sprints'] += (int) $sprint->wasRecentlyCreated;
            }
            if ($project->sprints()->where('status', 'active')->count() > 1) {
                throw ValidationException::withMessages([
                    'sprints' => 'سبرنت نشط واحد فقط لكل مشروع / Only one sprint per project can be active',
                ]);
            }

            foreach ($plan['tasks'] ?? [] as $order => $row) {
                $task = Task::withoutEvents(fn () => Task::firstOrCreate(
                    ['code' => $row['code']],
                    $this->filled($row, except: ['sprint', 'milestone']) + [
                        'project_id' => $project->id,
                        'product_id' => $project->product_id,
                        'sprint_id' => isset($row['sprint']) ? $sprintIds[$row['sprint']] : null,
                        'milestone_id' => isset($row['milestone']) ? $milestoneIds[$row['milestone']] : null,
                        'reporter_id' => $actor->id,
                        'kanban_order' => $order,
                        'status' => 'backlog',
                        'priority' => 'medium',
                        'completed_at' => ($row['status'] ?? null) === 'done' ? now() : null,
                    ]
                ));
                // Task codes are unique across the workspace, so never adopt another project's task silently.
                if ($task->project_id !== $project->id) {
                    throw ValidationException::withMessages([
                        "tasks.{$order}.code" => "رمز المهمة {$row['code']} مستخدم في مشروع آخر / Task code {$row['code']} belongs to another project",
                    ]);
                }
                if ($task->wasRecentlyCreated) {
                    $this->estimator->fill($task);
                    $task->saveQuietly();
                    $created['tasks']++;
                }
            }

            foreach ($plan['links'] ?? [] as $row) {
                $link = $project->links()->firstOrCreate(['url' => $row['url']], $this->filled($row) + ['user_id' => $actor->id]);
                $created['links'] += (int) $link->wasRecentlyCreated;
            }

            foreach ($plan['notes'] ?? [] as $row) {
                $note = $project->notes()->firstOrCreate(['title' => $row['title']], $this->filled($row) + ['user_id' => $actor->id]);
                $created['notes'] += (int) $note->wasRecentlyCreated;
            }

            $this->progress->refresh($project);

            return ['project' => $project, 'created' => $created];
        });
    }

    /**
     * Drops nulls so that column defaults and the fallbacks above apply.
     *
     * @param  array<string, mixed>  $row
     * @param  list<string>  $except
     * @return array<string, mixed>
     */
    private function filled(array $row, array $except = []): array
    {
        return array_filter(array_diff_key($row, array_flip($except)), fn ($value) => $value !== null);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function completedAt(array $row): array
    {
        return ($row['status'] ?? null) === 'completed' ? ['completed_at' => now()] : [];
    }
}
