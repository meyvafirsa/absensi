<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        RateLimiter::clear('admin-ip:127.0.0.1');
        RateLimiter::clear('admin-login:admin@example.com|ip:127.0.0.1');
    }

    private function admin(array $attributes = []): Admin
    {
        return Admin::create(array_merge([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ], $attributes));
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/admin/peserta')->assertRedirect(route('admin.login'));
    }

    public function test_login_page_is_accessible(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Masuk ke dashboard')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_admin_can_login_and_is_redirected_to_dashboard(): void
    {
        $admin = $this->admin();

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertNotNull($admin->fresh()->last_login_at);
    }

    public function test_password_is_never_stored_in_plain_text(): void
    {
        $admin = $this->admin();

        $this->assertNotSame('rahasia-sekali', $admin->getRawOriginal('password'));
        $this->assertTrue(Hash::check('rahasia-sekali', $admin->password));
    }

    public function test_login_is_case_insensitive_for_email(): void
    {
        $this->admin();

        $this->post('/admin/login', [
            'email' => '  ADMIN@Example.com ',
            'password' => 'rahasia-sekali',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
    }

    public function test_invalid_password_is_rejected(): void
    {
        $this->admin();

        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'salah',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_unknown_email_is_rejected(): void
    {
        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => 'tidak-ada@example.com',
                'password' => 'rahasia-sekali',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $this->admin(['is_active' => false]);

        $this->from('/admin/login')
            ->post('/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'rahasia-sekali',
            ])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_admin_can_logout(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post('/admin/logout')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_authenticated_admin_is_redirected_away_from_login_page(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/login')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_inactive_admin_session_is_terminated(): void
    {
        $admin = $this->admin(['is_active' => false]);

        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $this->admin();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'salah',
            ])->assertStatus(302);
        }

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'salah',
        ])->assertStatus(429);
    }

    public function test_participant_session_does_not_grant_admin_access(): void
    {
        Auth::guard('web')->login(new User([
            'name' => 'Peserta',
            'email' => 'peserta@example.com',
        ]));

        $this->get('/admin/peserta')->assertRedirect(route('admin.login'));
    }

    public function test_admin_create_command_creates_hashed_account(): void
    {
        $this->artisan('admin:create', [
            'email' => 'baru@example.com',
            '--name' => 'Admin Baru',
        ])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi kata sandi', 'rahasia123')
            ->assertSuccessful();

        $admin = Admin::query()->where('email', 'baru@example.com')->sole();

        $this->assertSame('Admin Baru', $admin->name);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));
    }

    public function test_admin_create_command_rejects_duplicate_email(): void
    {
        $this->admin();

        $this->artisan('admin:create', ['email' => 'admin@example.com'])
            ->assertFailed();

        $this->assertSame(1, Admin::query()->count());
    }

    public function test_admin_create_command_rejects_short_password(): void
    {
        $this->artisan('admin:create', [
            'email' => 'baru@example.com',
            '--name' => 'Admin Baru',
        ])
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'pendek')
            ->assertFailed();

        $this->assertSame(0, Admin::query()->count());
    }
}
