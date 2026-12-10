<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'admin_id',
        'admin_name',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'properties',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actionLabel(): string
    {
        return self::labels()[$this->action] ?? ucfirst(str_replace(['.', '_'], [' · ', ' '], $this->action));
    }

    public function actionIcon(): string
    {
        return match (true) {
            $this->action === 'admin.login' => 'box-arrow-in-right',
            $this->action === 'admin.logout' => 'box-arrow-right',
            str_starts_with($this->action, 'admin.') => 'person-gear',
            str_starts_with($this->action, 'settings.') => 'gear',
            str_starts_with($this->action, 'office_unit.') => 'diagram-3',
            str_starts_with($this->action, 'version.')
            || str_starts_with($this->action, 'letter.') => 'file-earmark-text',
            str_ends_with($this->action, '.exported') => 'filetype-csv',
            default => 'activity',
        };
    }

    /**
     * Warna badge mengikuti sifat tindakan: berhasil, informasi, atau netral.
     */
    public function actionTone(): string
    {
        return match (true) {
            str_ends_with($this->action, '.deleted'),
            str_ends_with($this->action, '.deactivated') => 'is-archived',
            str_ends_with($this->action, '.created'),
            str_ends_with($this->action, '.activated'),
            $this->action === 'admin.login' => 'is-approved',
            default => 'is-draft',
        };
    }

    public function subjectLabel(): string
    {
        if (! $this->subject_type || ! $this->subject_id) {
            return '—';
        }

        $label = match ($this->subject_type) {
            Admin::class => 'Akun admin',
            Participant::class => 'Peserta',
            Consent::class => 'Persetujuan',
            StatementVersion::class => 'Lembar Komitmen',
            OfficeUnit::class => 'Kode Uker',
            EventSetting::class => 'Pengaturan acara',
            default => class_basename($this->subject_type),
        };

        return $label.' #'.$this->subject_id;
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'admin.login' => 'Masuk panel',
            'admin.logout' => 'Keluar panel',
            'admin.created' => 'Akun admin dibuat',
            'admin.updated' => 'Akun admin diperbarui',
            'admin.activated' => 'Akun admin diaktifkan',
            'admin.deactivated' => 'Akun admin dinonaktifkan',
            'admin.profile_updated' => 'Profil admin diperbarui',
            'settings.updated' => 'Pengaturan acara diperbarui',
            'office_unit.created' => 'Kode Uker ditambahkan',
            'office_unit.updated' => 'Kode Uker diperbarui',
            'office_unit.activated' => 'Kode Uker diaktifkan',
            'office_unit.deactivated' => 'Kode Uker dinonaktifkan',
            'office_unit.imported' => 'Impor Kode Uker',
            'letter.created' => 'Lembar Komitmen dibuat',
            'letter.updated' => 'Lembar Komitmen diperbarui',
            'version.created' => 'Lembar Komitmen dibuat',
            'version.updated' => 'Lembar Komitmen diperbarui',
            'version.activated' => 'Lembar Komitmen diberlakukan',
            'version.deleted' => 'Draf Lembar Komitmen dihapus',
            'participants.exported' => 'Ekspor peserta',
            'consents.exported' => 'Ekspor persetujuan',
        ];
    }
}
