<?php

namespace Tests\Feature;

use App\Mail\TeamInvitationMail;
use App\Mail\WorkOsNotificationMail;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmailNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_user_and_adding_project_members_sends_invitation_and_project_emails(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $member = User::factory()->create(['role' => 'member', 'is_active' => true, 'locale' => 'ar']);
        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/users', [
            'name' => 'New Dev',
            'email' => 'newdev@novixa.dev',
            'password' => 'StrongPass123!',
            'role' => 'member',
        ])->assertCreated()->assertJsonPath('email_sent', true);

        Mail::assertSent(TeamInvitationMail::class, fn ($m) => $m->hasTo('newdev@novixa.dev'));

        $projectRes = $this->postJson('/api/v1/projects', [
            'code' => 'NVX-MAIL',
            'name_ar' => 'مشروع اختبار البريد',
            'name_en' => 'Mail Test Project',
            'type' => 'internal_product',
            'status' => 'active',
            'priority' => 'high',
            'lead_id' => $admin->id,
            'member_ids' => [$admin->id, $member->id],
        ])->assertCreated();

        Mail::assertQueued(WorkOsNotificationMail::class, fn ($m) => $m->hasTo($member->email) && $m->type === 'project.member_added');
        Mail::assertNotQueued(WorkOsNotificationMail::class, fn ($m) => $m->hasTo($admin->email));

        $secondMember = User::factory()->create(['role' => 'member', 'is_active' => true, 'locale' => 'en']);
        $projectId = $projectRes->json('project.id');

        $this->putJson("/api/v1/projects/{$projectId}", [
            'code' => 'NVX-MAIL',
            'name_ar' => 'مشروع اختبار البريد',
            'type' => 'internal_product',
            'status' => 'active',
            'priority' => 'high',
            'member_ids' => [$admin->id, $member->id, $secondMember->id],
        ])->assertOk();

        Mail::assertQueued(WorkOsNotificationMail::class, fn ($m) => $m->hasTo($secondMember->email) && $m->type === 'project.member_added');
    }

    public function test_task_assignment_comment_mention_and_deadline_reminders_queue_emails(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $dev = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $project = Project::create([
            'code' => 'NVX-TSK',
            'name_ar' => 'مشروع مهام',
            'name_en' => 'Task Project',
            'type' => 'internal_product',
            'status' => 'active',
            'priority' => 'medium',
            'lead_id' => $admin->id,
        ]);

        Sanctum::actingAs($admin);

        $taskRes = $this->postJson('/api/v1/tasks', [
            'project_id' => $project->id,
            'title_ar' => 'مهمة عاجلة',
            'title_en' => 'Urgent task',
            'status' => 'todo',
            'priority' => 'high',
            'assignee_id' => $dev->id,
            'due_date' => now()->addDay()->toDateString(),
        ])->assertCreated();

        Mail::assertQueued(WorkOsNotificationMail::class, fn ($m) => $m->hasTo($dev->email) && $m->type === 'task.assigned');

        $taskId = $taskRes->json('task.id');
        Sanctum::actingAs($dev);

        $this->postJson("/api/v1/tasks/{$taskId}/comments", [
            'comment' => 'Please review this update.',
            'mention_ids' => [$admin->id],
        ])->assertCreated();

        Mail::assertQueued(WorkOsNotificationMail::class, fn ($m) => $m->hasTo($admin->email) && $m->type === 'task.mentioned');

        $this->artisan('workos:deadline-reminders')->assertExitCode(0);
        Mail::assertQueued(WorkOsNotificationMail::class, fn ($m) => $m->hasTo($dev->email) && $m->type === 'task.due_soon');
    }

    public function test_admin_can_check_mail_status_and_send_test_email_while_member_is_forbidden(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);

        Sanctum::actingAs($member);
        $this->getJson('/api/v1/settings/mail-status')->assertForbidden();
        $this->postJson('/api/v1/settings/test-email')->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/settings/mail-status')
            ->assertOk()
            ->assertJsonStructure(['mailer', 'host', 'port', 'from_address', 'configured']);

        $this->postJson('/api/v1/settings/test-email', ['email' => 'qa@novixa.dev'])
            ->assertOk();

        Mail::assertSent(WorkOsNotificationMail::class, fn ($m) => $m->hasTo('qa@novixa.dev') && $m->type === 'system.test_email');
    }

    public function test_all_email_templates_render_cleanly_in_arabic_and_english(): void
    {
        $arUser = User::factory()->make(['name' => 'أحمد', 'email' => 'ahmed@novixa.dev', 'role' => 'admin', 'locale' => 'ar']);
        $enUser = User::factory()->make(['name' => 'Omar', 'email' => 'omar@novixa.dev', 'role' => 'member', 'locale' => 'en']);

        $invAr = (new TeamInvitationMail($arUser, 'Temp#1234', 'Admin'))->render();
        $invEn = (new TeamInvitationMail($enUser, null, 'Admin'))->render();

        $this->assertStringContainsString('dir="rtl"', $invAr);
        $this->assertStringContainsString('Temp#1234', $invAr);
        $this->assertStringContainsString('dir="ltr"', $invEn);

        $types = ['task.assigned', 'task.overdue', 'vault.expiring_soon', 'project.member_added', 'deal.won', 'system.test_email'];
        foreach ($types as $type) {
            $htmlAr = (new WorkOsNotificationMail($arUser, $type, 'عنوان عربي', 'English Title', 'تفاصيل', 'Details', '/vault'))->render();
            $htmlEn = (new WorkOsNotificationMail($enUser, $type, 'عنوان عربي', 'English Title', 'تفاصيل', 'Details', '/vault'))->render();

            $this->assertStringContainsString('dir="rtl"', $htmlAr);
            $this->assertStringContainsString('عنوان عربي', $htmlAr);
            $this->assertStringContainsString('dir="ltr"', $htmlEn);
            $this->assertStringContainsString('English Title', $htmlEn);
        }
    }
}
