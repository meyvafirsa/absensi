<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consent extends Model
{
    protected $fillable = [
        'participant_id',
        'statement_version_id',
        'reference_number',
        'approved_at',
        'ip_address',
        'user_agent',
        'document_path',
        'document_sha256',
        'signature_path',
        'signature_sha256',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function statementVersion(): BelongsTo
    {
        return $this->belongsTo(StatementVersion::class);
    }
}
