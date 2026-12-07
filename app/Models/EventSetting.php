<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventSetting extends Model
{
    protected $fillable = [
        'event_name',
        'organizer',
        'event_date',
        'event_location',
        'description',
        'logo_path',
        'logo_left_path',
        'logo_right_path',
        'website_url',
        'contact_email',
        'contact_phone',
        'letter_prefix',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    /**
     * Pengaturan acara disimpan pada satu baris (id = 1).
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            [
                'event_name' => config('app.name'),
                'website_url' => config('app.url'),
            ]
        );
    }
}
