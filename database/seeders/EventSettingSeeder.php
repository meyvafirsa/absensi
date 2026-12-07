<?php

namespace Database\Seeders;

use App\Models\EventSetting;
use Illuminate\Database\Seeder;

class EventSettingSeeder extends Seeder
{
    public function run(): void
    {
        EventSetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'event_name' => env('EVENT_NAME') ?: config('app.name'),
                'website_url' => config('app.url'),
                'letter_prefix' => 'SP',
            ]
        );
    }
}
