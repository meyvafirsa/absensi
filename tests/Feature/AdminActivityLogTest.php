<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\OfficeUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = Admin::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin, 'admin');
    }

    private function log(string $action, string $description, array $properties = []): ActivityLog
    {
        return ActivityLog::create([
            'admin_id' => $this->admin->id,
            'admin_name' => $this->admin->name,
            'action' => $action,
            'description' => $description,
            'properties' => $properties === [] ? null : $properties,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
        ]);
    }

    public function test_log_index_lists_entries_with_filters(): void
    {
        $this->log('admin.login', 'Masuk ke panel admin.');
        $this->log('office_unit.created', 'Menambahkan Kode Uker UK999.');
        $this->log('settings.updated', 'Memperbarui pengaturan acara.');

        $this->asAdmin()
            ->get('/admin/log')
            ->assertOk()
            ->assertSee('Masuk panel')
            ->assertSee('Menambahkan Kode Uker UK999.');

        $this->asAdmin()
            ->get('/admin/log?action=settings.updated')
            ->assertOk()
            ->assertSee('Memperbarui pengaturan acara.')
            ->assertDontSee('Menambahkan Kode Uker UK999.');

        $this->asAdmin()
            ->get('/admin/log?q=UK999')
            ->assertOk()
            ->assertSee('Menambahkan Kode Uker UK999.')
            ->assertDontSee('Memperbarui pengaturan acara.');
    }

    public function test_log_filter_by_date_range(): void
    {
        $old = $this->log('admin.login', 'Aktivitas lama.');
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->log('admin.login', 'Aktivitas baru.');

        $this->asAdmin()
            ->get('/admin/log?from='.now()->subDay()->toDateString())
            ->assertOk()
            ->assertSee('Aktivitas baru.')
            ->assertDontSee('Aktivitas lama.');
    }

    public function test_log_detail_shows_properties(): void
    {
        $log = $this->log('office_unit.updated', 'Memperbarui Kode Uker UK001.', [
            'changes' => ['branch_office' => ['from' => 'Lama', 'to' => 'Baru']],
        ]);

        $this->asAdmin()
            ->get('/admin/log/'.$log->id)
            ->assertOk()
            ->assertSee('Memperbarui Kode Uker UK001.')
            ->assertSee('branch_office')
            ->assertSee('Baru');
    }

    public function test_invalid_log_id_returns_not_found(): void
    {
        $this->asAdmin()->get('/admin/log/99999')->assertNotFound();
    }

    public function test_login_and_logout_are_logged(): void
    {
        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'admin.login',
        ]);

        $this->post('/admin/logout')->assertRedirect(route('admin.login'));

        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $this->admin->id,
            'action' => 'admin.logout',
        ]);
    }

    public function test_activity_log_records_actor_and_request_context(): void
    {
        $this->asAdmin()->post('/admin/uker', [
            'uker_code' => 'uk777',
            'branch_office' => 'Kantor Audit',
            'is_active' => '1',
        ]);

        $unit = OfficeUnit::query()->where('uker_code', 'UK777')->firstOrFail();

        $log = ActivityLog::query()->where('action', 'office_unit.created')->firstOrFail();

        $this->assertSame($this->admin->id, $log->admin_id);
        $this->assertSame('Administrator', $log->admin_name);
        $this->assertSame($unit->getMorphClass(), $log->subject_type);
        $this->assertSame($unit->id, $log->subject_id);
        $this->assertSame('127.0.0.1', $log->ip_address);
        $this->assertSame('Kode Uker', substr($log->subjectLabel(), 0, 9));
    }

    public function test_log_labels_and_tones_are_defined(): void
    {
        $label = $this->log('office_unit.deactivated', 'Menonaktifkan uker.');

        $this->assertSame('Kode Uker dinonaktifkan', $label->actionLabel());
        $this->assertSame('is-archived', $label->actionTone());
        $this->assertSame('diagram-3', $label->actionIcon());
    }
}
