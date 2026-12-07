<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Participant extends Model
{
    protected $fillable = [
        'personal_number',
        'name',
        'position',
        'office_unit_id',
        'uker_code',
        'branch_office',
        'email',
        'phone',
    ];

    public function officeUnit(): BelongsTo
    {
        return $this->belongsTo(OfficeUnit::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }

    public function latestConsent(): HasOne
    {
        return $this->hasOne(Consent::class)->latestOfMany('approved_at');
    }

    public function hasConsented(): bool
    {
        return $this->consents()->exists();
    }
}
