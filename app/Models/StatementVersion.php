<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StatementVersion extends Model
{
    protected $fillable = [
        'version_number',
        'title',
        'body',
        'is_active',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Draft = belum pernah diterbitkan. Hanya draft yang boleh diubah/dihapus.
     */
    public function isDraft(): bool
    {
        return ! $this->is_active && $this->published_at === null;
    }

    public function isArchived(): bool
    {
        return ! $this->is_active && $this->published_at !== null;
    }

    public function statusLabel(): string
    {
        if ($this->is_active) {
            return 'Aktif';
        }

        return $this->isDraft() ? 'Draft' : 'Arsip';
    }

    public function canBeEdited(): bool
    {
        return $this->isDraft();
    }

    public function canBeDeleted(): bool
    {
        return ! $this->is_active && ! $this->consents()->exists();
    }
}
