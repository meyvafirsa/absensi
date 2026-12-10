<?php

namespace Tests\Feature;

use App\Models\EventSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_landing_page_renders_event_information_and_cta(): void
    {
        EventSetting::create([
            'event_name' => 'Rapat Koordinasi Nasional',
            'organizer' => 'Panitia Acara',
            'event_date' => '2026-12-01',
            'event_location' => 'Jakarta',
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Rapat Koordinasi Nasional')
            ->assertSee('Lembar Komitmen')
            ->assertSee('Mulai Isi Lembar Komitmen')
            ->assertSee('Jakarta')
            ->assertSee(route('participant.register'), false);
    }

    public function test_event_date_is_formatted_in_indonesian(): void
    {
        EventSetting::create([
            'event_name' => 'Rapat Koordinasi Nasional',
            'event_date' => '2026-12-01',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('01 Desember 2026');
    }

    public function test_registration_page_is_reachable(): void
    {
        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Cek data peserta')
            ->assertSee('Personal Number')
            ->assertSee(route('participant.register.store'), false)
            ->assertSee(route('home'), false);
    }
}
