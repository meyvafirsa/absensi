<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    public const METHOD_SELF = 'self';

    public const METHOD_MANUAL = 'manual';

    protected $fillable = [
        'participant_id',
        'checked_in_at',
        'method',
        'recorded_by_admin_id',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'recorded_by_admin_id');
    }
}
