<?php

namespace Tests\Feature;

use App\Mail\WorkOsNotificationMail;
use App\Models\CompanyAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompanyVaultTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_company_account_with_encrypted_secrets_and_reveal_with_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Sanctum::actingAs($admin);

        $res = $this->postJson('/api/v1/company-accounts', [
            'title' => 'Contabo VPS Main',
            'category' => 'server_vps',
            'platform' => 'Contabo',
            'url' => 'https://my.contabo.com',
            'handle' => '161.97.75.64',
            'login_identifier' => 'root',
            'password' => 'SuperSecretServerPass!23',
            'ssh_key' => "ssh-ed25519 AAAA... novixa-prod\n-----BEGIN OPENSSH PRIVATE KEY-----",
            'recovery_codes' => '1111-2222, 3333-4444',
            'notes' => 'Primary production VPS hosting Mailcow and WorkOS',
            'plans' => 'Upgrade RAM before Q2',
            'visibility' => 'admins_only',
            'billing_cycle' => 'monthly',
            'cost_amount' => 14.99,
            'cost_currency' => 'USD',
            'expires_at' => now()->addDays(5)->toDateString(),
            'remind_days_before' => 7,
            'reminder_note' => 'Renew Contabo VPS subscription',
        ])->assertCreated();

        $id = $res->json('account.id');

        $res->assertJsonPath('account.has_password', true)
            ->assertJsonPath('account.has_ssh_key', true)
            ->assertJsonPath('account.has_recovery_codes', true)
            ->assertJsonMissingPath('account.password')
            ->assertJsonMissingPath('account.ssh_key')
            ->assertJsonMissingPath('account.recovery_codes');

        $this->getJson('/api/v1/company-accounts')
            ->assertOk()
            ->assertJsonMissingPath('data.0.password')
            ->assertJsonMissingPath('data.0.ssh_key');

        $raw = DB::table('company_accounts')->where('id', $id)->first();
        $this->assertNotSame('SuperSecretServerPass!23', $raw->password);
        $this->assertStringNotContainsString('OPENSSH PRIVATE KEY', (string) $raw->ssh_key);

        $this->postJson("/api/v1/company-accounts/{$id}/reveal")
            ->assertOk()
            ->assertJsonPath('password', 'SuperSecretServerPass!23')
            ->assertJsonPath('recovery_codes', '1111-2222, 3333-4444');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'company_account.secret_revealed',
            'user_id' => $admin->id,
        ]);
    }

    public function test_company_vault_enforces_role_visibility_and_blocks_guests(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $manager = User::factory()->create(['role' => 'manager', 'is_active' => true]);
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $guest = User::factory()->create(['role' => 'guest', 'is_active' => true]);

        $adminOnly = CompanyAccount::create([
            'title' => 'Root SSH',
            'category' => 'server_vps',
            'visibility' => 'admins_only',
            'password' => 'secret-1',
        ]);
        $managerOnly = CompanyAccount::create([
            'title' => 'Novixa Instagram',
            'category' => 'social_media',
            'visibility' => 'managers',
            'password' => 'secret-2',
        ]);
        $teamVisible = CompanyAccount::create([
            'title' => 'Q1 Social Plan',
            'category' => 'plan_idea',
            'visibility' => 'team',
        ]);

        Sanctum::actingAs($guest);
        $this->getJson('/api/v1/company-accounts')->assertForbidden();
        $this->getJson("/api/v1/company-accounts/{$teamVisible->id}")->assertForbidden();
        $this->postJson("/api/v1/company-accounts/{$teamVisible->id}/reveal")->assertForbidden();

        Sanctum::actingAs($member);
        $memberList = $this->getJson('/api/v1/company-accounts')->assertOk()->json('data');
        $this->assertSame([$teamVisible->id], collect($memberList)->pluck('id')->all());
        $this->getJson("/api/v1/company-accounts/{$adminOnly->id}")->assertForbidden();
        $this->postJson("/api/v1/company-accounts/{$managerOnly->id}/reveal")->assertForbidden();
        $this->postJson('/api/v1/company-accounts', ['title' => 'Test', 'category' => 'note'])->assertForbidden();

        Sanctum::actingAs($manager);
        $managerList = $this->getJson('/api/v1/company-accounts')->assertOk()->json('data');
        $this->assertSame([$managerOnly->id, $teamVisible->id], collect($managerList)->pluck('id')->sort()->values()->all());
        $this->postJson("/api/v1/company-accounts/{$adminOnly->id}/reveal")->assertForbidden();
        $this->postJson("/api/v1/company-accounts/{$managerOnly->id}/reveal")->assertOk()->assertJsonPath('password', 'secret-2');

        Sanctum::actingAs($admin);
        $adminList = $this->getJson('/api/v1/company-accounts')->assertOk()->json('data');
        $this->assertCount(3, $adminList);
    }

    public function test_account_reminders_command_notifies_and_emails_admins_idempotently(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        CompanyAccount::create([
            'title' => 'novixa.dev Domain',
            'category' => 'domain_hosting',
            'visibility' => 'admins_only',
            'expires_at' => now()->addDays(3)->toDateString(),
            'remind_days_before' => 7,
            'reminder_note' => 'Renew domain before expiry',
        ]);

        CompanyAccount::create([
            'title' => 'Social Media Campaign',
            'category' => 'plan_idea',
            'visibility' => 'managers',
            'remind_at' => now()->toDateString(),
            'reminder_note' => 'Review Ramadan social posts',
        ]);

        $this->artisan('workos:account-reminders')->assertExitCode(0);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'vault.expiring_soon',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'vault.reminder',
        ]);

        Mail::assertQueued(WorkOsNotificationMail::class, 2);

        $this->artisan('workos:account-reminders')->assertExitCode(0);
        Mail::assertQueued(WorkOsNotificationMail::class, 2);
    }
}
