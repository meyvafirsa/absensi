<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\EventSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEventSettingTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');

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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event_name' => 'Rapat Koordinasi Nasional',
            'organizer' => 'Divisi Sumber Daya Manusia',
            'event_date' => '2027-03-15',
            'event_location' => 'Aula Kantor Pusat, Jakarta',
            'description' => 'Acara tahunan seluruh kantor cabang.',
            'website_url' => 'https://example.co.id/acara',
            'contact_email' => 'panitia@example.co.id',
            'contact_phone' => '0812-3456-7890',
            'letter_prefix' => 'rkn',
            'remove_logo' => '0',
        ], $overrides);
    }

    public function test_guest_cannot_open_event_settings(): void
    {
        $this->get('/admin/pengaturan')->assertRedirect(route('admin.login'));
        $this->put('/admin/pengaturan', $this->payload())->assertRedirect(route('admin.login'));
    }

    public function test_settings_page_shows_current_event_data(): void
    {
        $setting = EventSetting::current();
        $setting->update([
            'event_name' => 'Acara Contoh',
            'event_location' => 'Bandung',
        ]);

        $this->asAdmin()->get('/admin/pengaturan')
            ->assertOk()
            ->assertSee('Pengaturan Acara')
            ->assertSee('Acara Contoh')
            ->assertSee('Bandung');
    }

    public function test_admin_can_update_event_settings(): void
    {
        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload())
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $setting = EventSetting::current();

        $this->assertSame('Rapat Koordinasi Nasional', $setting->event_name);
        $this->assertSame('Divisi Sumber Daya Manusia', $setting->organizer);
        $this->assertSame('2027-03-15', $setting->event_date->format('Y-m-d'));
        $this->assertSame('Aula Kantor Pusat, Jakarta', $setting->event_location);
        $this->assertSame('https://example.co.id/acara', $setting->website_url);
        $this->assertSame('panitia@example.co.id', $setting->contact_email);
        $this->assertSame('0812-3456-7890', $setting->contact_phone);
        $this->assertSame('RKN', $setting->letter_prefix);
    }

    public function test_settings_validation_rejects_invalid_input(): void
    {
        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload([
                'event_name' => '',
                'website_url' => 'example.co.id',
                'contact_email' => 'bukan-email',
                'letter_prefix' => 'SP/2024',
            ]))
            ->assertSessionHasErrors(['event_name', 'website_url', 'contact_email', 'letter_prefix']);

        $this->assertSame(EventSetting::current()->event_name, config('app.name'));
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        EventSetting::current()->update([
            'organizer' => 'Panitia',
            'event_date' => '2027-01-01',
            'event_location' => 'Jakarta',
            'description' => 'Deskripsi',
            'website_url' => 'https://example.co.id',
            'contact_email' => 'panitia@example.co.id',
            'contact_phone' => '081234567890',
            'letter_prefix' => 'SP',
        ]);

        $this->asAdmin()
            ->put('/admin/pengaturan', [
                'event_name' => 'Acara Sederhana',
                'organizer' => '',
                'event_date' => '',
                'event_location' => '',
                'description' => '',
                'website_url' => '',
                'contact_email' => '',
                'contact_phone' => '',
                'letter_prefix' => '',
            ])
            ->assertRedirect(route('admin.settings.edit'));

        $setting = EventSetting::current();

        $this->assertNull($setting->organizer);
        $this->assertNull($setting->event_date);
        $this->assertNull($setting->event_location);
        $this->assertNull($setting->website_url);
        $this->assertNull($setting->contact_email);
        $this->assertNull($setting->contact_phone);
        $this->assertNull($setting->letter_prefix);
    }

    public function test_logo_can_be_uploaded_and_replaced(): void
    {
        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload([
                'logo' => UploadedFile::fake()->image('logo-lama.png', 200, 200),
            ]))
            ->assertRedirect(route('admin.settings.edit'));

        $oldPath = EventSetting::current()->logo_path;

        $this->assertNotNull($oldPath);
        Storage::disk('public')->assertExists($oldPath);

        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload([
                'logo' => UploadedFile::fake()->image('logo-baru.jpg', 240, 240),
            ]))
            ->assertRedirect(route('admin.settings.edit'));

        $newPath = EventSetting::current()->logo_path;

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertExists($newPath);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_logo_can_be_removed(): void
    {
        Storage::disk('public')->put('branding/logo.png', 'dummy');

        EventSetting::current()->update(['logo_path' => 'branding/logo.png']);

        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload(['remove_logo' => '1']))
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertNull(EventSetting::current()->logo_path);
        Storage::disk('public')->assertMissing('branding/logo.png');
    }

    public function test_logo_must_be_a_supported_image(): void
    {
        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload([
                'logo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('logo');

        $this->assertNull(EventSetting::current()->logo_path);
    }

    public function test_letterhead_logos_can_be_uploaded_replaced_and_removed(): void
    {
        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload([
                'logo_left' => UploadedFile::fake()->image('kiri.png', 160, 80),
                'logo_right' => UploadedFile::fake()->image('kanan.jpg', 160, 80),
            ]))
            ->assertRedirect(route('admin.settings.edit'));

        $setting = EventSetting::current();
        $leftPath = $setting->logo_left_path;
        $rightPath = $setting->logo_right_path;

        $this->assertNotNull($leftPath);
        $this->assertNotNull($rightPath);
        Storage::disk('public')->assertExists($leftPath);
        Storage::disk('public')->assertExists($rightPath);

        $this->asAdmin()->get('/admin/pengaturan')
            ->assertOk()
            ->assertSee('Pratinjau kop Lembar Komitmen')
            ->assertSee('Logo kiri')
            ->assertSee('Logo kanan');

        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload([
                'logo_left' => UploadedFile::fake()->image('kiri-baru.png', 180, 90),
                'remove_logo_right' => '1',
            ]))
            ->assertRedirect(route('admin.settings.edit'));

        $setting->refresh();

        $this->assertNotSame($leftPath, $setting->logo_left_path);
        $this->assertNull($setting->logo_right_path);
        Storage::disk('public')->assertMissing($leftPath);
        Storage::disk('public')->assertMissing($rightPath);
        Storage::disk('public')->assertExists($setting->logo_left_path);
    }

    public function test_letterhead_logo_must_be_a_supported_image(): void
    {
        $this->asAdmin()
            ->put('/admin/pengaturan', $this->payload([
                'logo_left' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('logo_left');

        $this->assertNull(EventSetting::current()->logo_left_path);
    }

    public function test_participant_landing_page_reflects_updated_event(): void
    {
        $this->asAdmin()->put('/admin/pengaturan', $this->payload([
            'event_name' => 'Seminar Nasional 2027',
            'event_date' => '2027-05-20',
            'event_location' => 'Surabaya',
        ]));

        $this->get('/')
            ->assertOk()
            ->assertSee('Seminar Nasional 2027')
            ->assertSee('Surabaya');
    }
}
