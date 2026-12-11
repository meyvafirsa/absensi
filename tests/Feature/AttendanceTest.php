<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Attendance;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function participant(array $attributes = []): Participant
    {
        return Participant::create(array_merge([
            'personal_number' => '12345678',
            'name' => 'Budi Santoso',
            'position' => 'Supervisor',
            'uker_code' => 'KC Batu',
            'branch_office' => 'Malang',
        ], $attributes));
    }

    private function admin(): Admin
    {
        return Admin::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'rahasia-sekali',
            'is_active' => true,
        ]);
    }

    public function test_attendance_form_is_available(): void
    {
        $this->get('/absensi')
            ->assertOk()
            ->assertSee('Catat kehadiran Anda')
            ->assertSee('name="personal_number"', false)
            ->assertDontSee('Isi Surat Pernyataan')
            ->assertDontSee('Mulai Isi Surat');
    }

    public function test_unknown_personal_number_is_rejected(): void
    {
        $this->post('/absensi', ['personal_number' => '99999999'])
            ->assertRedirect(route('attendance.form'))
            ->assertSessionHas('pn_not_found', '99999999')
            ->assertSessionMissing('attendance_participant_id');

        $this->assertSame(0, Attendance::count());
    }

    public function test_personal_number_must_be_exactly_eight_digits(): void
    {
        foreach (['1234567', '123456789', 'ABCDEFGH'] as $invalid) {
            $this->post('/absensi', ['personal_number' => $invalid])
                ->assertSessionHasErrors('personal_number');
        }

        $this->assertSame(0, Attendance::count());
    }

    public function test_registered_personal_number_moves_to_confirmation_without_saving(): void
    {
        $participant = $this->participant();

        $this->post('/absensi', ['personal_number' => ' 12345678 '])
            ->assertRedirect(route('attendance.confirm'))
            ->assertSessionHas('attendance_participant_id', $participant->id);

        $this->assertSame(0, Attendance::count());

        $this->get('/absensi/konfirmasi')
            ->assertOk()
            ->assertSee('Konfirmasi kehadiran')
            ->assertSee($participant->name);
    }

    public function test_participant_can_confirm_attendance_once(): void
    {
        $participant = $this->participant();

        $this->withSession(['attendance_participant_id' => $participant->id])
            ->post('/absensi/konfirmasi')
            ->assertRedirect(route('attendance.success'))
            ->assertSessionHas('attendance_id');

        $attendance = Attendance::query()->sole();

        $this->assertSame($participant->id, $attendance->participant_id);
        $this->assertSame(Attendance::METHOD_SELF, $attendance->method);

        $this->get('/absensi/selesai')
            ->assertOk()
            ->assertSee('Kehadiran tercatat')
            ->assertSee($participant->name)
            ->assertDontSee('Kembali ke Absensi')
            ->assertDontSee('Kembali ke Beranda')
            ->assertDontSee('Poster QR Absensi')
            ->assertDontSee('href="'.route('attendance.form').'"', false)
            ->assertDontSee('Isi Surat Pernyataan')
            ->assertDontSee('Mulai Isi Surat');
    }

    public function test_repeated_confirmation_does_not_create_duplicate_rows(): void
    {
        $participant = $this->participant();

        $this->withSession(['attendance_participant_id' => $participant->id])
            ->post('/absensi/konfirmasi')
            ->assertRedirect(route('attendance.success'));

        $this->withSession(['attendance_participant_id' => $participant->id])
            ->post('/absensi/konfirmasi')
            ->assertRedirect(route('attendance.success'));

        $this->assertSame(1, Attendance::count());
    }

    public function test_already_checked_in_participant_is_sent_to_success_page(): void
    {
        $participant = $this->participant();

        Attendance::create([
            'participant_id' => $participant->id,
            'checked_in_at' => now(),
            'method' => Attendance::METHOD_SELF,
        ]);

        $this->post('/absensi', ['personal_number' => '12345678'])
            ->assertRedirect(route('attendance.success'))
            ->assertSessionHas('info');
    }

    public function test_confirmation_requires_a_registered_lookup_in_session(): void
    {
        $this->get('/absensi/konfirmasi')
            ->assertRedirect(route('attendance.form'));

        $this->post('/absensi/konfirmasi')
            ->assertRedirect(route('attendance.form'));

        $this->assertSame(0, Attendance::count());
    }

    public function test_admin_attendance_page_shows_summary_and_rows(): void
    {
        $admin = $this->admin();
        $present = $this->participant(['personal_number' => '11111111', 'name' => 'Peserta Hadir']);
        $this->participant(['personal_number' => '22222222', 'name' => 'Peserta Belum']);

        Attendance::create([
            'participant_id' => $present->id,
            'checked_in_at' => now(),
            'method' => Attendance::METHOD_SELF,
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/absensi')
            ->assertOk()
            ->assertSee('Absensi Kehadiran')
            ->assertSee('Peserta Hadir')
            ->assertSee('Peserta Belum')
            ->assertSee('Hadir');
    }

    public function test_guest_cannot_open_admin_attendance_page(): void
    {
        $this->get('/admin/absensi')->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_mark_attendance_manually(): void
    {
        $admin = $this->admin();
        $participant = $this->participant();

        $this->actingAs($admin, 'admin')
            ->post('/admin/absensi', ['personal_number' => '12345678'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $attendance = Attendance::query()->sole();

        $this->assertSame(Attendance::METHOD_MANUAL, $attendance->method);
        $this->assertSame($admin->id, $attendance->recorded_by_admin_id);
    }

    public function test_admin_manual_marking_twice_keeps_single_row(): void
    {
        $admin = $this->admin();
        $this->participant();

        $this->actingAs($admin, 'admin')
            ->post('/admin/absensi', ['personal_number' => '12345678'])
            ->assertSessionHas('success');

        $this->actingAs($admin, 'admin')
            ->post('/admin/absensi', ['personal_number' => '12345678'])
            ->assertSessionHas('info');

        $this->assertSame(1, Attendance::count());
    }

    public function test_admin_manual_marking_rejects_unknown_personal_number(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/absensi', ['personal_number' => '99999999'])
            ->assertSessionHas('error');

        $this->assertSame(0, Attendance::count());
    }

    public function test_admin_can_cancel_attendance(): void
    {
        $admin = $this->admin();
        $participant = $this->participant();

        $attendance = Attendance::create([
            'participant_id' => $participant->id,
            'checked_in_at' => now(),
            'method' => Attendance::METHOD_SELF,
        ]);

        $this->actingAs($admin, 'admin')
            ->delete('/admin/absensi/'.$attendance->id)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('attendances', ['id' => $attendance->id]);
    }

    public function test_admin_can_filter_by_attendance_status(): void
    {
        $admin = $this->admin();
        $present = $this->participant(['personal_number' => '11111111', 'name' => 'Peserta Hadir']);
        $this->participant(['personal_number' => '22222222', 'name' => 'Peserta Belum']);

        Attendance::create([
            'participant_id' => $present->id,
            'checked_in_at' => now(),
            'method' => Attendance::METHOD_SELF,
        ]);

        $this->actingAs($admin, 'admin')
            ->get('/admin/absensi?status=hadir')
            ->assertOk()
            ->assertSee('Peserta Hadir')
            ->assertDontSee('Peserta Belum');

        $this->actingAs($admin, 'admin')
            ->get('/admin/absensi?status=belum')
            ->assertOk()
            ->assertSee('Peserta Belum')
            ->assertDontSee('Peserta Hadir');
    }

    public function test_admin_can_export_attendance_csv(): void
    {
        $admin = $this->admin();
        $present = $this->participant(['personal_number' => '11111111', 'name' => 'Peserta Hadir']);
        $this->participant(['personal_number' => '22222222', 'name' => 'Peserta Belum']);

        Attendance::create([
            'participant_id' => $present->id,
            'checked_in_at' => now(),
            'method' => Attendance::METHOD_MANUAL,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get('/admin/absensi/ekspor')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        $this->assertStringContainsString('Peserta Hadir', $content);
        $this->assertStringContainsString('Peserta Belum', $content);
        $this->assertStringContainsString('Hadir', $content);
        $this->assertStringContainsString('Belum hadir', $content);
        $this->assertStringContainsString('Panitia', $content);
    }

    public function test_attendance_qr_page_is_separate_from_registration_qr(): void
    {
        $this->get('/absensi/qr')
            ->assertOk()
            ->assertSee('Pindai QR untuk Absensi')
            ->assertSee(route('attendance.qr.svg'), false);

        $this->get('/absensi/qr/svg')
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');

        $this->get('/absensi/qr/png')
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_attendance_qr_uses_configured_target(): void
    {
        config(['qr.attendance_target_url' => 'https://contoh.test/absensi']);

        $this->get('/absensi/qr')
            ->assertOk()
            ->assertSee('https://contoh.test/absensi', false);
    }

    public function test_registration_flow_is_not_affected_by_attendance(): void
    {
        $participant = $this->participant();

        $this->post('/daftar', ['personal_number' => '12345678'])
            ->assertRedirect(route('participant.statement'));

        $this->assertSame(0, Attendance::count());
    }
}
