<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectSprint;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EffortAndFinanceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $lead;

    private User $dev;

    private User $other;

    private User $guest;

    private Project $project;

    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'owner'])->fresh();
        $this->lead = User::factory()->create(['role' => 'manager'])->fresh();
        $this->dev = User::factory()->create(['role' => 'member'])->fresh();
        $this->other = User::factory()->create(['role' => 'member'])->fresh();
        $this->guest = User::factory()->create(['role' => 'guest'])->fresh();
        $this->project = Project::create([
            'code' => 'T-1', 'name_ar' => 'مشروع', 'name_en' => 'Project', 'status' => 'planning', 'priority' => 'medium',
            'lead_id' => $this->lead->id, 'start_date' => '2027-01-01', 'due_date' => '2027-04-11',
        ]);
        $this->project->members()->sync([$this->lead->id, $this->dev->id, $this->other->id, $this->guest->id]);
        $this->base = "/api/v1/projects/{$this->project->id}";
    }

    /** @param array<string, mixed> $attributes */
    private function task(array $attributes = []): Task
    {
        static $n = 0;

        return Task::create($attributes + [
            'code' => 'X-'.++$n, 'title_ar' => 'مهمة', 'project_id' => $this->project->id, 'status' => 'todo',
            'priority' => 'medium', 'reporter_id' => $this->owner->id, 'points' => 1,
        ]);
    }

    public function test_new_tasks_get_a_free_estimate_and_manual_values_win(): void
    {
        $this->actingAs($this->lead);
        $small = $this->postJson('/api/v1/tasks', ['title_ar' => 'تعديل نص زر', 'project_id' => $this->project->id])->assertCreated()->json('task');
        $big = $this->postJson('/api/v1/tasks', ['title_ar' => 'بناء نظام دفع كامل وربطه مع بوابة خارجية', 'project_id' => $this->project->id])->assertCreated()->json('task');

        $this->assertSame('auto', $small['estimate_source']);
        $this->assertGreaterThan($small['points'], $big['points']);
        $this->assertEquals($big['points'] * 3, $big['estimated_hours']);

        $manual = $this->postJson('/api/v1/tasks', ['title_ar' => 'بناء نظام دفع كامل', 'points' => 2, 'project_id' => $this->project->id])->json('task');
        $this->assertSame(2, $manual['points']);
        $this->assertSame('manual', $manual['estimate_source']);

        $this->postJson('/api/v1/tasks', ['title_ar' => 'x', 'points' => 4])->assertUnprocessable();
        $this->postJson('/api/v1/tasks/suggest', ['title' => 'إصلاح خطأ في صفحة الدخول', 'project_id' => $this->project->id])
            ->assertOk()->assertJsonPath('suggestion.type', 'bug')->assertJsonStructure(['suggestion' => ['points', 'hours', 'due_date', 'assignee']]);
    }

    public function test_progress_is_weighted_and_milestones_and_status_follow_the_tasks(): void
    {
        $milestone = $this->project->milestones()->create(['title_ar' => 'مرحلة']);
        $this->actingAs($this->dev);
        $big = $this->task(['points' => 8, 'assignee_id' => $this->dev->id, 'milestone_id' => $milestone->id]);
        $this->task(['points' => 2, 'assignee_id' => $this->other->id]);
        $this->assertSame('planning', $this->project->refresh()->status);

        $this->patchJson("/api/v1/tasks/{$big->id}/status", ['status' => 'in_progress'])->assertOk();
        $this->assertSame('active', $this->project->refresh()->status);
        $this->assertSame('in_progress', $milestone->refresh()->status);

        $this->patchJson("/api/v1/tasks/{$big->id}/status", ['status' => 'done'])->assertOk();
        $this->assertSame(80, $this->project->refresh()->progress_percentage);
        $this->assertSame('completed', $milestone->refresh()->status);

        $big->delete();
        $this->assertSame(0, $this->project->refresh()->progress_percentage);
    }

    public function test_moving_a_task_reorders_the_column_and_stays_inside_the_project(): void
    {
        $sprint = $this->project->sprints()->create(['number' => 1, 'name_ar' => 'الأول', 'status' => 'planned', 'end_date' => '2027-01-14']);
        $foreign = Project::create(['code' => 'T-2', 'name_ar' => 'آخر', 'name_en' => 'Other', 'status' => 'active', 'priority' => 'low']);
        $foreignSprint = $foreign->sprints()->create(['number' => 1, 'name_ar' => 'x', 'status' => 'planned']);
        $foreignTask = $this->task(['project_id' => $foreign->id, 'kanban_order' => 9]);
        [$a, $b] = [$this->task(), $this->task()];

        $this->actingAs($this->lead);
        $this->patchJson("/api/v1/tasks/{$b->id}/move", ['status' => 'in_progress', 'sprint_id' => $sprint->id, 'ordered_ids' => [$b->id, $a->id, $foreignTask->id]])->assertOk();
        $b->refresh();
        $this->assertSame(['in_progress', $sprint->id, 0], [$b->status, $b->sprint_id, $b->kanban_order]);
        $this->assertSame('2027-01-14', $b->due_date->format('Y-m-d'));
        $this->assertSame(1, $a->refresh()->kanban_order);
        $this->assertSame(9, $foreignTask->refresh()->kanban_order);

        $this->patchJson("/api/v1/tasks/{$b->id}/move", ['sprint_id' => $foreignSprint->id])->assertUnprocessable();
        $this->actingAs($this->dev)->patchJson("/api/v1/tasks/{$a->id}/move", ['status' => 'done'])->assertForbidden();
    }

    public function test_time_and_effort_per_developer(): void
    {
        $this->actingAs($this->dev);
        $mine = $this->task(['points' => 3, 'assignee_id' => $this->dev->id, 'status' => 'done', 'completed_at' => now(), 'due_date' => now()->addDay()]);
        $this->task(['points' => 1, 'assignee_id' => $this->other->id, 'status' => 'done', 'completed_at' => now(), 'due_date' => now()->subDays(3)]);
        $this->task(['points' => 5, 'assignee_id' => $this->other->id, 'due_date' => now()->subDay()]);

        $this->postJson("/api/v1/tasks/{$mine->id}/time", ['hours' => 1.5])->assertCreated()->assertJsonPath('actual_hours', 1.5);
        $entry = $mine->timeEntries()->first();
        $this->actingAs($this->other)->deleteJson("/api/v1/tasks/{$mine->id}/time/{$entry->id}")->assertForbidden();
        $this->actingAs($this->guest)->postJson("/api/v1/tasks/{$mine->id}/time", ['hours' => 1])->assertForbidden();

        $rows = collect($this->actingAs($this->dev)->getJson("{$this->base}/effort")->assertOk()->json('data'))->keyBy('user.id');
        $this->assertEquals([3, 75.0, 1.5, 100], [$rows[$this->dev->id]['done_points'], $rows[$this->dev->id]['effort_percent'], $rows[$this->dev->id]['hours_logged'], $rows[$this->dev->id]['on_time_percent']]);
        $this->assertEquals([1, 25.0, 1, 0], [$rows[$this->other->id]['done_points'], $rows[$this->other->id]['effort_percent'], $rows[$this->other->id]['overdue_tasks'], $rows[$this->other->id]['on_time_percent']]);
        $this->assertFalse($rows->has($this->guest->id));

        $this->actingAs($this->guest)->getJson("{$this->base}/effort")->assertForbidden();
        $this->actingAs($this->dev)->getJson('/api/v1/team/effort')->assertForbidden();
        $this->actingAs($this->lead)->getJson('/api/v1/team/effort')->assertOk();
    }

    public function test_company_share_equals_one_member_and_the_rest_follows_effort(): void
    {
        $this->task(['points' => 3, 'assignee_id' => $this->dev->id, 'status' => 'done']);
        $this->task(['points' => 1, 'assignee_id' => $this->other->id, 'status' => 'done']);

        $this->actingAs($this->owner);
        $this->putJson("{$this->base}/finance", ['currency' => 'USD', 'contract_minor' => 200000, 'company_share_mode' => 'equal_member', 'team_split' => 'effort'])->assertOk();
        $add = fn (array $data) => $this->postJson("{$this->base}/transactions", $data + ['title' => 't'])->assertCreated();
        $add(['kind' => 'client_payment', 'amount_minor' => 110001, 'paid_on' => '2027-01-05']);
        $add(['kind' => 'client_payment', 'amount_minor' => 50000, 'due_date' => now()->subDay()->toDateString()]);
        $add(['kind' => 'expense', 'amount_minor' => 10000, 'paid_on' => '2027-01-06']);
        $add(['kind' => 'payout', 'amount_minor' => 20000, 'paid_on' => '2027-01-07', 'user_id' => $this->dev->id]);
        $this->postJson("{$this->base}/transactions", ['kind' => 'payout', 'title' => 't', 'amount_minor' => 5])->assertUnprocessable();

        $summary = $this->getJson("{$this->base}/finance")->assertOk()->json('summary');
        // Three team members (the guest is not one), so the company takes 1/4 of 1000.01.
        $this->assertEquals(25.0, $summary['company_percent']);
        $this->assertSame([25000, 89999, 50000, 0], [$summary['company_minor'], $summary['outstanding_minor'], $summary['overdue_minor'], $summary['unassigned_minor']]);
        $members = collect($summary['members'])->keyBy('user.id');
        $this->assertSame(75001, $members->sum('earned_minor'));
        $this->assertSame([56251, 20000, 36251], [$members[$this->dev->id]['earned_minor'], $members[$this->dev->id]['paid_minor'], $members[$this->dev->id]['balance_minor']]);
        $this->assertSame(0, $members[$this->lead->id]['earned_minor']);

        $this->getJson('/api/v1/finance')->assertOk()->assertJsonPath('totals.0.received_minor', 110001)->assertJsonCount(1, 'upcoming');
        $this->assertStringNotContainsString('110001', AuditLog::all()->toJson());
        $this->assertDatabaseHas('notifications', ['user_id' => $this->dev->id, 'type' => 'finance.payout']);
    }

    public function test_finance_is_private(): void
    {
        $this->task(['points' => 3, 'assignee_id' => $this->dev->id, 'status' => 'done']);
        $this->project->transactions()->create(['kind' => 'client_payment', 'title' => 'سرية', 'amount_minor' => 1000, 'paid_on' => '2027-01-05']);

        foreach ([$this->lead, $this->dev] as $user) {
            $this->actingAs($user)->getJson("{$this->base}/finance")->assertOk()
                ->assertJsonPath('can_manage', false)->assertJsonPath('mine.user.id', $user->id)
                ->assertJsonMissingPath('summary')->assertJsonMissingPath('transactions')->assertDontSee('سرية');
            $this->putJson("{$this->base}/finance", [])->assertForbidden();
            $this->postJson("{$this->base}/transactions", [])->assertForbidden();
            $this->getJson('/api/v1/finance')->assertForbidden();
        }
        $this->actingAs($this->guest)->getJson("{$this->base}/finance")->assertForbidden();
        $outsider = User::factory()->create(['role' => 'member'])->fresh();
        $this->actingAs($outsider)->getJson("{$this->base}/finance")->assertOk()->assertExactJson(['can_manage' => false, 'currency' => 'USD', 'mine' => null, 'payouts' => []]);
    }

    public function test_templates_create_dated_weighted_tasks(): void
    {
        $this->assertGreaterThanOrEqual(4, ProjectTemplate::count());
        $phases = [
            ['title_ar' => 'تصميم', 'tasks' => [['title_ar' => 'واجهة', 'points' => 5]]],
            ['title_ar' => 'بناء', 'tasks' => [['title_ar' => 'برمجة', 'points' => 13], ['title_ar' => 'اختبار الشاشات', 'points' => 2]]],
        ];
        $this->actingAs($this->lead)->postJson('/api/v1/project-templates', ['name_ar' => 'ق', 'phases' => $phases])->assertForbidden();
        $id = $this->actingAs($this->owner)->postJson('/api/v1/project-templates', ['name_ar' => 'ق', 'phases' => $phases])->assertCreated()->json('template.id');

        $this->actingAs($this->dev)->postJson("{$this->base}/apply-template", ['template_id' => $id])->assertForbidden();
        $this->actingAs($this->lead)->postJson("{$this->base}/apply-template", ['template_id' => $id])->assertCreated()->assertJsonPath('created', 3);
        // 100 days, 20 points: the first phase holds a quarter of the weight.
        $this->assertSame('2027-01-26', $this->project->tasks()->where('title_ar', 'واجهة')->first()->due_date->format('Y-m-d'));
        $this->assertSame('2027-04-11', $this->project->tasks()->where('title_ar', 'برمجة')->first()->due_date->format('Y-m-d'));

        $this->actingAs($this->owner)->postJson("{$this->base}/save-as-template", ['name_ar' => 'نسخة'])->assertCreated()
            ->assertJsonPath('template.tasks_count', 3)->assertJsonPath('template.phases.0.title_ar', 'تصميم');
    }

    public function test_status_changes_and_mentions_notify_the_right_people(): void
    {
        $first = $this->task(['assignee_id' => $this->dev->id]);
        $next = $this->task(['assignee_id' => $this->other->id]);
        $next->dependencies()->attach($first->id, ['type' => 'blocks']);

        $this->actingAs($this->dev)->patchJson("/api/v1/tasks/{$first->id}/status", ['status' => 'in_review'])->assertOk();
        $this->assertDatabaseHas('notifications', ['user_id' => $this->lead->id, 'type' => 'task.in_review']);
        $this->patchJson("/api/v1/tasks/{$first->id}/status", ['status' => 'done'])->assertOk();
        $this->assertDatabaseHas('notifications', ['user_id' => $this->other->id, 'type' => 'task.unblocked']);
        $this->assertSame(0, Notification::where('user_id', $this->dev->id)->count());

        $outsider = User::factory()->create(['role' => 'guest'])->fresh();
        $this->postJson("/api/v1/tasks/{$first->id}/comments", ['comment' => 'انظر', 'mention_ids' => [$this->lead->id, $outsider->id]])->assertCreated();
        $this->assertDatabaseHas('notifications', ['user_id' => $this->lead->id, 'type' => 'task.mentioned']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $outsider->id]);
    }

    public function test_sprints_follow_the_calendar(): void
    {
        $this->travelTo('2027-02-10 08:00');
        $make = fn (int $n, string $status, string $start, string $end) => $this->project->sprints()
            ->create(['number' => $n, 'name_ar' => "س{$n}", 'status' => $status, 'start_date' => $start, 'end_date' => $end]);
        $one = $make(1, 'active', '2027-01-25', '2027-02-07');
        $two = $make(2, 'planned', '2027-02-08', '2027-02-21');
        $open = $this->task(['sprint_id' => $one->id, 'due_date' => '2027-02-07']);

        $this->artisan('workos:sync-schedule')->assertSuccessful();
        $this->artisan('workos:sync-schedule')->assertSuccessful();
        $this->assertSame(['active', 'planned'], [$one->refresh()->status, $two->refresh()->status]);
        $this->assertSame(1, Notification::where('type', 'sprint.ended')->count());

        // The deadline of carried-over work follows the new sprint.
        $this->actingAs($this->lead)->patchJson("{$this->base}/sprints/{$one->id}", ['status' => 'completed', 'carry_over_to' => $two->id])->assertOk();
        $this->assertSame('2027-02-21', $open->refresh()->due_date->format('Y-m-d'));

        $this->artisan('workos:sync-schedule')->assertSuccessful();
        $this->assertSame('active', ProjectSprint::find($two->id)->status);

        $this->patchJson("{$this->base}/sprints/{$two->id}", ['end_date' => '2027-02-25'])->assertOk();
        $this->assertSame('2027-02-25', $open->refresh()->due_date->format('Y-m-d'));
    }

    public function test_payment_reminders_go_to_admins_once(): void
    {
        $this->project->transactions()->create(['kind' => 'client_payment', 'title' => 'الدفعة الأولى', 'amount_minor' => 1000, 'due_date' => now()->subDay()]);
        $this->artisan('workos:sync-schedule')->assertSuccessful();
        $this->artisan('workos:sync-schedule')->assertSuccessful();
        $this->assertSame([$this->owner->id], Notification::where('type', 'finance.payment_overdue')->pluck('user_id')->all());
    }

    public function test_portfolio_arrangement_and_work_rules(): void
    {
        $second = Project::create(['code' => 'T-2', 'name_ar' => 'آخر', 'name_en' => 'Other', 'status' => 'planning', 'priority' => 'urgent']);
        $this->actingAs($this->lead)->patchJson("{$this->base}/arrange", ['status' => 'active', 'is_focused' => true, 'ordered_ids' => []])->assertForbidden();
        $this->actingAs($this->owner)->patchJson("{$this->base}/arrange", ['status' => 'active', 'is_focused' => true, 'ordered_ids' => [$this->project->id]])->assertOk();
        $this->getJson('/api/v1/projects')->assertOk()->assertJsonPath('data.0.id', $this->project->id)->assertJsonPath('data.1.id', $second->id);

        $rules = ['hours_per_point' => 2, 'daily_hours' => 6, 'auto_estimate' => false, 'auto_sprints' => true, 'auto_milestones' => true];
        $this->actingAs($this->lead)->putJson('/api/v1/settings/work-rules', $rules)->assertForbidden();
        $this->actingAs($this->owner)->putJson('/api/v1/settings/work-rules', $rules)->assertOk()->assertJsonPath('rules.auto_estimate', false);
        $this->postJson('/api/v1/tasks', ['title_ar' => 'بلا تقدير'])->assertCreated()->assertJsonPath('task.points', null);
    }

    public function test_backfill_estimates_old_tasks(): void
    {
        $old = $this->task(['points' => null]);
        $this->artisan('workos:estimate-tasks')->assertSuccessful();
        $this->assertSame('auto', $old->refresh()->estimate_source);
        $this->assertNotNull($old->points);
    }

    public function test_only_the_author_and_admins_change_a_document(): void
    {
        $body = ['title_ar' => 'دليل', 'slug' => 'guide', 'category' => 'sop', 'content_ar' => 'نص'];
        $id = $this->actingAs($this->lead)->postJson('/api/v1/knowledge', $body)->assertCreated()->json('page.id');
        $this->putJson("/api/v1/knowledge/{$id}", ['title_ar' => 'دليل جديد'] + $body)->assertOk()->assertJsonPath('page.title_ar', 'دليل جديد');

        $other = User::factory()->create(['role' => 'member'])->fresh();
        $this->actingAs($other)->putJson("/api/v1/knowledge/{$id}", $body)->assertForbidden();
        $this->deleteJson("/api/v1/knowledge/{$id}")->assertForbidden();
        $this->actingAs($this->owner)->deleteJson("/api/v1/knowledge/{$id}")->assertOk();
    }
}
