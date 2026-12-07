<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        RateLimiter::clear('admin-ip:127.0.0.1');
        RateLimiter::clear('admin-login:admin@example.com|ip:127.0.0.1');

        $this->admin = Admin::create([
            'name' => 'Administrator Utama',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    public function test_guest_cannot_manage_admin_accounts(): void
    {
        $this->get('/admin/akun-admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/akun')->assertRedirect(route('admin.login'));
        $this->get('/admin/log')->assertRedirect(route('admin.login'));
    }

    public function test_index_lists_admins_and_hides_password(): void
    {
        Admin::create([
            'name' => 'Rekan Admin',
            'email' => 'rekan@example.com',
            'password' => 'rahasia-lain',
            'is_active' => false,
        ]);

        $this->asAdmin()
            ->get('/admin/akun-admin')
            ->assertOk()
            ->assertSee('Administrator Utama')
            ->assertSee('rekan@example.com')
            ->assertSee('Nonaktif')
            ->assertDontSee('rahasia-lain');
    }

    public function test_admin_can_create_another_admin(): void
    {
        $response = $this->asAdmin()->post('/admin/akun-admin', [
            'name' => '  Admin   Kedua  ',
            'email' => 'KEDUA@example.com',
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.admins.index'));

        $created = Admin::query()->where('email', 'kedua@example.com')->firstOrFail();

        $this->assertSame('Admin Kedua', $created->name);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('kata-sandi-baru', $created->password));
        $this->assertNotSame('kata-sandi-baru', $created->password);
        $this->assertSame('admin.created', ActivityLog::query()->latest('id')->first()->action);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $this->asAdmin()
            ->from('/admin/akun-admin/baru')
            ->post('/admin/akun-admin', [
                'name' => 'Duplikat',
                'email' => 'admin@example.com',
                'password' => 'kata-sandi-baru',
                'password_confirmation' => 'kata-sandi-baru',
            ])
            ->assertRedirect('/admin/akun-admin/baru')
            ->assertSessionHasErrors('email');

        $this->assertSame(1, Admin::query()->count());
    }

    public function test_admin_update_changes_data_and_optional_password(): void
    {
        $target = Admin::create([
            'name' => 'Admin Lama',
            'email' => 'lama@example.com',
            'password' => 'sandi-lama-123',
            'is_active' => true,
        ]);

        $this->asAdmin()
            ->put('/admin/akun-admin/'.$target->id, [
                'name' => 'Admin Baru',
                'email' => 'baru@example.com',
                'password' => '',
                'password_confirmation' => '',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $target->refresh();

        $this->assertSame('Admin Baru', $target->name);
        $this->assertSame('baru@example.com', $target->email);
        $this->assertTrue(Hash::check('sandi-lama-123', $target->password));

        $log = ActivityLog::query()->where('action', 'admin.updated')->latest('id')->firstOrFail();

        $this->assertFalse($log->properties['password_changed']);
        $this->assertArrayHasKey('email', $log->properties['changes']);
        $this->assertStringNotContainsString('sandi-lama-123', json_encode($log->properties));
    }

    public function test_admin_update_can_reset_password(): void
    {
        $target = Admin::create([
            'name' => 'Admin Lain',
            'email' => 'lain@example.com',
            'password' => 'sandi-lama-123',
            'is_active' => true,
        ]);

        $this->asAdmin()
            ->put('/admin/akun-admin/'.$target->id, [
                'name' => 'Admin Lain',
                'email' => 'lain@example.com',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $this->assertTrue(Hash::check('sandi-baru-456', $target->fresh()->password));
        $this->assertTrue(
            ActivityLog::query()->where('action', 'admin.updated')->latest('id')->first()->properties['password_changed']
        );
    }

    public function test_admin_cannot_deactivate_self_through_update(): void
    {
        $this->asAdmin()
            ->from('/admin/akun-admin/'.$this->admin->id.'/ubah')
            ->put('/admin/akun-admin/'.$this->admin->id, [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'is_active' => '0',
            ])
            ->assertRedirect('/admin/akun-admin/'.$this->admin->id.'/ubah')
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_toggle_deactivates_and_reactivates_another_admin(): void
    {
        $target = Admin::create([
            'name' => 'Admin Kedua',
            'email' => 'kedua@example.com',
            'password' => 'sandi-lama-123',
            'is_active' => true,
        ]);

        $this->asAdmin()
            ->post('/admin/akun-admin/'.$target->id.'/status')
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('success');

        $this->assertFalse($target->fresh()->is_active);

        $this->asAdmin()->post('/admin/akun-admin/'.$target->id.'/status');

        $this->assertTrue($target->fresh()->is_active);
        $this->assertSame(2, ActivityLog::query()->whereIn('action', [
            'admin.deactivated', 'admin.activated',
        ])->count());
    }

    public function test_admin_cannot_toggle_own_status(): void
    {
        $this->asAdmin()
            ->post('/admin/akun-admin/'.$this->admin->id.'/status')
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_deactivated_admin_session_is_rejected(): void
    {
        $this->asAdmin()->get('/admin')->assertOk();

        $this->admin->update(['is_active' => false]);

        $this->get('/admin')
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('error');
    }

    public function test_profile_update_only_changes_own_account(): void
    {
        $other = Admin::create([
            'name' => 'Admin Lain',
            'email' => 'lain@example.com',
            'password' => 'sandi-lama-123',
            'is_active' => true,
        ]);

        $this->asAdmin()
            ->put('/admin/akun', [
                'name' => 'Nama Saya Baru',
                'email' => 'saya@example.com',
                'current_password' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('admin.profile.edit'));

        $this->assertSame('Nama Saya Baru', $this->admin->fresh()->name);
        $this->assertSame('saya@example.com', $this->admin->fresh()->email);
        $this->assertSame('lain@example.com', $other->fresh()->email);
        $this->assertSame('admin.profile_updated', ActivityLog::query()->latest('id')->first()->action);
    }

    public function test_profile_password_change_requires_current_password(): void
    {
        $this->asAdmin()
            ->from('/admin/akun')
            ->put('/admin/akun', [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'current_password' => 'salah-total',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect('/admin/akun')
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('rahasia-sekali', $this->admin->fresh()->password));
    }

    public function test_profile_can_change_password_with_current_password(): void
    {
        $this->asAdmin()
            ->put('/admin/akun', [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'current_password' => 'rahasia-sekali',
                'password' => 'sandi-baru-456',
                'password_confirmation' => 'sandi-baru-456',
            ])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('sandi-baru-456', $this->admin->fresh()->password));
    }

    public function test_password_is_never_stored_in_activity_log(): void
    {
        $this->asAdmin()->put('/admin/akun', [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'current_password' => 'rahasia-sekali',
            'password' => 'sandi-baru-456',
            'password_confirmation' => 'sandi-baru-456',
        ]);

        $payload = ActivityLog::query()->get()->map(
            fn (ActivityLog $log) => json_encode([$log->description, $log->properties])
        )->implode(' ');

        $this->assertStringNotContainsString('sandi-baru-456', $payload);
        $this->assertStringNotContainsString('rahasia-sekali', $payload);
    }
}
