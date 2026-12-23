<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeamProvisioningCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_ensure_team_syncs_all_novixa_core_users(): void
    {
        $this->artisan('workos:ensure-team', ['--password' => 'secret123'])
            ->assertSuccessful();

        $radwan = User::where('email', 'ak01redwan@novixa.dev')->firstOrFail();
        $this->assertSame('owner', $radwan->role);
        $this->assertTrue($radwan->is_active);

        $ahmed = User::where('email', 'ahmed@novixa.dev')->firstOrFail();
        $this->assertSame('owner', $ahmed->role);
        $this->assertTrue($ahmed->is_active);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ak01redwan@novixa.dev',
            'password' => 'secret123',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ahmed@novixa.dev',
            'password' => 'secret123',
        ])->assertOk();
    }

    public function test_ensure_team_never_touches_existing_accounts(): void
    {
        $user = User::factory()->create([
            'email' => 'sara@novixa.dev', 'role' => 'member', 'is_active' => false, 'password' => Hash::make('her-own-password'),
        ]);

        $this->artisan('workos:ensure-team', ['--password' => 'secret123'])->assertSuccessful();

        $user->refresh();
        $this->assertTrue(Hash::check('her-own-password', $user->password));
        $this->assertSame('member', $user->role);
        $this->assertFalse($user->is_active);
    }

    public function test_ensure_team_uses_random_passwords_by_default(): void
    {
        $this->artisan('workos:ensure-team')->assertSuccessful();

        $this->assertCount(7, User::all());
        $this->assertFalse(User::all()->contains(fn (User $u) => Hash::check('password123', $u->password)));
    }

    public function test_retire_default_passwords_replaces_them_and_revokes_sessions(): void
    {
        $safe = User::factory()->create(['role' => 'owner', 'is_active' => true, 'password' => Hash::make('a-strong-one')]);
        $safe->createToken('web');
        $exposed = User::factory()->create(['role' => 'admin', 'password' => Hash::make('password123')]);
        $exposed->createToken('web');

        $this->artisan('workos:retire-default-passwords')->assertSuccessful();

        $this->assertFalse(Hash::check('password123', $exposed->refresh()->password));
        $this->assertSame(0, $exposed->tokens()->count());
        $this->assertTrue(Hash::check('a-strong-one', $safe->refresh()->password));
        $this->assertSame(1, $safe->tokens()->count());
    }

    public function test_retire_default_passwords_refuses_to_lock_every_owner_out(): void
    {
        $owner = User::factory()->create(['role' => 'owner', 'is_active' => true, 'password' => Hash::make('password123')]);

        $this->artisan('workos:retire-default-passwords')->assertFailed();

        $this->assertTrue(Hash::check('password123', $owner->refresh()->password));
    }

    public function test_only_an_owner_can_appoint_an_owner_and_deactivation_ends_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $member = User::factory()->create(['role' => 'member', 'is_active' => true]);
        $member->createToken('web');

        $this->actingAs($admin)->putJson("/api/v1/users/{$member->id}", ['role' => 'owner'])->assertForbidden();
        $this->actingAs($admin)->patchJson("/api/v1/users/{$member->id}/toggle-active")->assertOk();
        $this->assertSame(0, $member->tokens()->count());
    }

    public function test_user_set_command_creates_and_updates_credentials(): void
    {
        $this->artisan('workos:user-set', [
            'email' => 'custom@novixa.dev',
            'password' => 'customPass#2026',
            '--name' => 'Custom User',
            '--role' => 'manager',
        ])->assertSuccessful();

        $user = User::where('email', 'custom@novixa.dev')->firstOrFail();
        $this->assertSame('manager', $user->role);
        $this->assertSame('Custom User', $user->name);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'custom@novixa.dev',
            'password' => 'customPass#2026',
        ])->assertOk();
    }
}
