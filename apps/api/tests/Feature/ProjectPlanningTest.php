<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectNote;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProjectPlanningTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private User $guest;

    private Project $project;

    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->owner = User::where('email', 'ahmed@novixa.dev')->firstOrFail();
        $this->member = User::where('email', 'omar@novixa.dev')->firstOrFail();
        $this->guest = User::where('role', 'guest')->firstOrFail();
        $this->project = Project::whereHas('members', fn ($q) => $q->where('users.id', $this->guest->id))->firstOrFail();
        $this->base = "/api/v1/projects/{$this->project->id}";
    }

    public function test_sprint_lifecycle_and_carry_over_of_open_tasks(): void
    {
        $this->actingAs($this->owner);
        $first = $this->postJson("{$this->base}/sprints", ['name_ar' => 'الأول', 'status' => 'active'])
            ->assertCreated()->assertJsonPath('sprint.number', 1)->json('sprint.id');
        $second = $this->postJson("{$this->base}/sprints", ['name_ar' => 'الثاني'])
            ->assertCreated()->assertJsonPath('sprint.number', 2)->assertJsonPath('sprint.status', 'planned')->json('sprint.id');

        // Only one sprint may be active at a time.
        $this->patchJson("{$this->base}/sprints/{$second}", ['status' => 'active'])->assertUnprocessable();

        $done = $this->task(['sprint_id' => $first, 'status' => 'done']);
        $open = $this->task(['sprint_id' => $first, 'status' => 'in_progress']);

        $this->patchJson("{$this->base}/sprints/{$first}", ['status' => 'completed', 'carry_over_to' => $second])->assertOk();
        $this->assertSame($first, $done->refresh()->sprint_id);
        $this->assertSame($second, $open->refresh()->sprint_id);

        $this->patchJson("{$this->base}/sprints/{$second}", ['status' => 'active'])->assertOk();

        // Deleting a sprint keeps its tasks.
        $this->deleteJson("{$this->base}/sprints/{$second}")->assertOk();
        $this->assertNull($open->refresh()->sprint_id);
    }

    public function test_sprint_dates_are_checked_against_stored_values(): void
    {
        $this->actingAs($this->owner);
        $id = $this->postJson("{$this->base}/sprints", ['name_ar' => 'س', 'start_date' => '2027-01-10', 'end_date' => '2027-01-20'])
            ->assertCreated()->json('sprint.id');

        $this->patchJson("{$this->base}/sprints/{$id}", ['end_date' => '2027-01-01'])->assertUnprocessable();
    }

    public function test_members_and_guests_cannot_change_the_plan(): void
    {
        foreach ([$this->member, $this->guest] as $user) {
            $this->actingAs($user);
            $this->postJson("{$this->base}/sprints", ['name_ar' => 'x'])->assertForbidden();
            $this->postJson("{$this->base}/milestones", ['title_ar' => 'x'])->assertForbidden();
            $this->postJson('/api/v1/projects/import', $this->plan())->assertForbidden();
        }
    }

    public function test_milestone_can_be_completed_edited_and_deleted(): void
    {
        $this->actingAs($this->owner);
        $id = $this->postJson("{$this->base}/milestones", ['title_ar' => 'محطة', 'due_date' => '2027-02-01'])
            ->assertCreated()->assertJsonPath('milestone.status', 'pending')->assertJsonPath('milestone.due_date', '2027-02-01')
            ->json('milestone.id');

        $this->patchJson("{$this->base}/milestones/{$id}", ['status' => 'completed'])->assertOk();
        $this->assertNotNull(DB::table('project_milestones')->find($id)->completed_at);
        $this->patchJson("{$this->base}/milestones/{$id}", ['status' => 'in_progress'])->assertOk();
        $this->assertNull(DB::table('project_milestones')->find($id)->completed_at);

        $other = Project::whereKeyNot($this->project->id)->firstOrFail();
        $this->patchJson("/api/v1/projects/{$other->id}/milestones/{$id}", ['status' => 'completed'])->assertNotFound();

        $this->deleteJson("{$this->base}/milestones/{$id}")->assertOk();
        $this->assertDatabaseMissing('project_milestones', ['id' => $id]);
    }

    public function test_task_sprint_must_belong_to_the_task_project(): void
    {
        $this->actingAs($this->owner);
        $other = Project::whereKeyNot($this->project->id)->firstOrFail();
        $foreign = $other->sprints()->create(['number' => 9, 'name_ar' => 'غريب']);
        $own = $this->project->sprints()->create(['number' => 9, 'name_ar' => 'لنا']);

        $this->postJson('/api/v1/tasks', ['title_ar' => 'مهمة', 'project_id' => $this->project->id, 'sprint_id' => $foreign->id])
            ->assertUnprocessable()->assertJsonValidationErrors('sprint_id');

        $task = $this->task(['sprint_id' => $own->id]);
        $this->putJson("/api/v1/tasks/{$task->id}", ['sprint_id' => $foreign->id])->assertUnprocessable();

        // Moving to another project leaves the old sprint behind.
        $this->putJson("/api/v1/tasks/{$task->id}", ['project_id' => $other->id])->assertOk()->assertJsonPath('task.sprint_id', null);
    }

    public function test_vault_password_is_encrypted_and_only_revealed_to_the_team(): void
    {
        $this->actingAs($this->owner);
        $response = $this->postJson("{$this->base}/notes", ['title' => 'خادم', 'type' => 'credential', 'username' => 'root', 'password' => 'S3cret-Value'])
            ->assertCreated()->assertJsonPath('note.has_password', true);
        $this->assertStringNotContainsString('S3cret-Value', $response->getContent());
        $id = $response->json('note.id');

        $this->assertStringNotContainsString('S3cret-Value', DB::table('project_notes')->find($id)->password);
        $this->assertStringNotContainsString('S3cret-Value', $this->getJson($this->base)->assertOk()->getContent());

        $this->actingAs($this->member)->postJson("{$this->base}/notes/{$id}/reveal")->assertOk()->assertJsonPath('password', 'S3cret-Value');
        $this->assertTrue(AuditLog::where('action', 'project.credential_revealed')->where('user_id', $this->member->id)->exists());

        // Editing other fields keeps the password.
        $this->actingAs($this->owner)->patchJson("{$this->base}/notes/{$id}", ['title' => 'خادم الإنتاج'])->assertOk();
        $this->assertSame('S3cret-Value', ProjectNote::findOrFail($id)->password);

        $this->actingAs($this->guest);
        $this->postJson("{$this->base}/notes/{$id}/reveal")->assertForbidden();
        $this->assertNotContains($id, collect($this->getJson($this->base)->assertOk()->json('project.notes'))->pluck('id'));
    }

    public function test_migration_encrypts_plain_passwords_and_recalculates_progress(): void
    {
        $id = DB::table('project_notes')->insertGetId(['project_id' => $this->project->id, 'title' => 'قديم', 'password' => 'legacy-plain']);
        $migration = require database_path('migrations/2026_12_23_000001_create_project_sprints_and_encrypt_vault.php');

        $migration->down();
        $this->assertSame('legacy-plain', DB::table('project_notes')->find($id)->password);
        $this->project->tasks()->delete();
        $this->task(['status' => 'done']);
        $this->task();
        DB::table('projects')->where('id', $this->project->id)->update(['progress_percentage' => 77]);
        $migration->up();
        $this->assertSame(50, $this->project->refresh()->progress_percentage);
        $this->assertNotSame('legacy-plain', DB::table('project_notes')->find($id)->password);
        $this->assertSame('legacy-plain', ProjectNote::findOrFail($id)->password);
    }

    public function test_projects_are_sorted_by_real_priority(): void
    {
        $rank = ['urgent' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];
        Project::query()->first()->update(['priority' => 'medium']);
        Project::query()->latest('id')->first()->update(['priority' => 'high']);

        $ranks = collect($this->actingAs($this->owner)->getJson('/api/v1/projects')->json('data'))->map(fn ($p) => $rank[$p['priority']]);
        $this->assertSame($ranks->sort()->values()->all(), $ranks->all());
    }

    public function test_guest_sees_only_permitted_tasks_and_cannot_create(): void
    {
        $hidden = Task::whereNot('project_id', $this->project->id)->firstOrFail();
        $visible = $this->task();
        $this->actingAs($this->guest);

        $codes = collect($this->getJson('/api/v1/tasks?kanban=1')->assertOk()->json('data'))->pluck('code');
        $this->assertNotContains($hidden->code, $codes);
        $this->assertContains($visible->code, $codes);
        $this->postJson('/api/v1/tasks', ['title_ar' => 'x'])->assertForbidden();

        $activeIds = collect($this->getJson('/api/v1/dashboard')->assertOk()->json('active_projects'))->pluck('id');
        $this->assertEmpty($activeIds->diff([$this->project->id]));
    }

    public function test_unknown_sort_column_is_ignored(): void
    {
        $this->actingAs($this->owner)->getJson('/api/v1/tasks?sort_by=nope;drop&sort_order=sideways')->assertOk();
    }

    public function test_cancelled_tasks_do_not_hold_progress_down(): void
    {
        $this->project->tasks()->delete();
        $this->task(['status' => 'done']);
        $this->task(['status' => 'cancelled']);

        $this->assertSame(100, $this->project->recalculateProgress());

        $this->actingAs($this->owner);
        $listed = collect($this->getJson('/api/v1/projects')->assertOk()->json('data'))->firstWhere('id', $this->project->id);
        $this->assertSame([1, 1, 100], [$listed['tasks_count'], $listed['completed_tasks_count'], $listed['progress_percentage']]);
        $this->assertIsArray($listed['milestones']);
    }

    public function test_plan_import_is_additive_and_keeps_team_edits(): void
    {
        $this->actingAs($this->owner);
        $this->postJson('/api/v1/projects/import', $this->plan())->assertCreated()
            ->assertJsonPath('created', ['milestones' => 1, 'sprints' => 2, 'tasks' => 2, 'links' => 1, 'notes' => 1]);

        $project = Project::where('code', 'NVX-T')->firstOrFail();
        $task = Task::where('code', 'NVXT-001')->firstOrFail();
        $this->assertSame($project->sprints()->where('number', 0)->value('id'), $task->sprint_id);
        $this->assertNotNull($task->milestone_id);
        $this->assertSame(50, $project->progress_percentage);

        $task->update(['title_ar' => 'عدّله الفريق']);
        $plan = $this->plan();
        $plan['tasks'][] = ['code' => 'NVXT-003', 'title_ar' => 'جديدة'];
        $this->postJson('/api/v1/projects/import', $plan)->assertCreated()->assertJsonPath('created.tasks', 1)->assertJsonPath('created.sprints', 0);
        $this->assertSame('عدّله الفريق', $task->refresh()->title_ar);
    }

    public function test_plan_import_is_all_or_nothing(): void
    {
        $plan = $this->plan();
        $plan['tasks'][1]['code'] = Task::firstOrFail()->code; // owned by another project

        $this->actingAs($this->owner)->postJson('/api/v1/projects/import', $plan)->assertUnprocessable();
        $this->assertDatabaseMissing('projects', ['code' => 'NVX-T']);

        $plan = $this->plan();
        $plan['tasks'][0]['sprint'] = 77;
        $this->postJson('/api/v1/projects/import', $plan)->assertUnprocessable()->assertJsonValidationErrors('tasks.0.sprint');
    }

    /** @param array<string, mixed> $attributes */
    private function task(array $attributes = []): Task
    {
        static $n = 0;

        return Task::create($attributes + [
            'code' => 'PT-'.++$n, 'title_ar' => 'مهمة', 'project_id' => $this->project->id, 'status' => 'todo', 'priority' => 'medium',
        ]);
    }

    /** @return array<string, mixed> */
    private function plan(): array
    {
        return [
            'version' => 1,
            'product' => ['slug' => 'nvx-test', 'name_ar' => 'منتج', 'name_en' => 'Product'],
            'project' => ['code' => 'NVX-T', 'name_ar' => 'مشروع', 'type' => 'internal_product', 'status' => 'active', 'priority' => 'urgent'],
            'milestones' => [['key' => 'm1', 'title_ar' => 'الإطلاق', 'due_date' => '2027-03-01']],
            'sprints' => [
                ['number' => 0, 'name_ar' => 'التأسيس', 'status' => 'active'],
                ['number' => 1, 'name_ar' => 'الأول'],
            ],
            'tasks' => [
                ['code' => 'NVXT-001', 'title_ar' => 'أولى', 'status' => 'done', 'sprint' => 0, 'milestone' => 'm1'],
                ['code' => 'NVXT-002', 'title_ar' => 'ثانية', 'sprint' => 1],
            ],
            'links' => [['title' => 'المستودع', 'url' => 'https://example.com/repo', 'category' => 'repo']],
            'notes' => [['title' => 'قواعد', 'content' => 'نص', 'type' => 'plan']],
        ];
    }
}
