<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Masuk');
    }

    public function test_user_can_login_and_logout(): void
    {
        $this->post(route('login.store'), ['email' => 'staff@test.local', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->staff);
        $this->assertNotNull($this->staff->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'login', 'user_id' => $this->staff->id]);
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_logged(): void
    {
        $this->post(route('login.store'), ['email' => 'staff@test.local', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $log = AuditLog::where('event', 'login_failed')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('salah', json_encode($log->toArray()));
    }

    public function test_inactive_user_cannot_login_and_is_kicked_out(): void
    {
        $this->staff->update(['is_active' => false]);
        $this->post(route('login.store'), ['email' => 'staff@test.local', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->staff)->get('/')->assertRedirect(route('login'));
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['email' => 'staff@test.local', 'password' => 'x']);
        }
        $this->post(route('login.store'), ['email' => 'staff@test.local', 'password' => 'password'])->assertStatus(429);
    }

    public function test_must_change_password_forces_profile_page(): void
    {
        $this->staff->update(['must_change_password' => true]);
        $this->actingAs($this->staff)->get(route('devices.index'))->assertRedirect(route('profile.edit'));
        $this->actingAs($this->staff)->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'BaruAman123', 'password_confirmation' => 'BaruAman123',
        ])->assertRedirect(route('profile.edit'));
        $this->assertFalse($this->staff->fresh()->must_change_password);
        $this->actingAs($this->staff->fresh())->get(route('devices.index'))->assertOk();
    }

    public function test_weak_password_rejected(): void
    {
        $this->actingAs($this->staff)->put(route('profile.password'), [
            'current_password' => 'password', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertSessionHasErrors('password');
    }

    public function test_ip_restriction_blocks_outside_network(): void
    {
        config(['smileit.allowed_ips' => ['10.10.0.0/16']]);
        $this->get(route('login'))->assertForbidden();
        config(['smileit.allowed_ips' => ['127.0.0.0/8']]);
        $this->get(route('login'))->assertOk();
    }

    public function test_seeder_creates_admin_with_forced_password_change(): void
    {
        User::query()->forceDelete();
        $this->seed(\Database\Seeders\AdminUserSeeder::class);
        $admin = User::first();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->must_change_password);
    }
}
