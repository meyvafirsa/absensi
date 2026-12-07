<aside class="identity-card d-lg-none" aria-label="Identitas peserta">
    <div class="identity-card-head">
        <span class="identity-card-avatar">
            <i class="bi bi-person-check" aria-hidden="true"></i>
        </span>

        <div class="identity-card-copy">
            <p class="section-label mb-1">Identitas peserta</p>
            <p class="identity-card-name">{{ $participant->name }}</p>
            <span class="identity-card-pn">PN {{ $participant->personal_number }}</span>
        </div>
    </div>

    <dl class="identity-card-grid">
        <div>
            <dt>Jabatan</dt>
            <dd>{{ $participant->position ?: 'Supervisor' }}</dd>
        </div>
        <div>
            <dt>Unit Kerja</dt>
            <dd>{{ $participant->uker_code }}</dd>
        </div>
        <div class="identity-card-wide">
            <dt>Branch Office</dt>
            <dd>{{ $participant->branch_office }}</dd>
        </div>
    </dl>

    <p class="identity-card-note">
        Data diambil dari data peserta panitia. Jika ada yang tidak sesuai, hubungi panitia.
        <a href="{{ $changeUrl ?? route('participant.register') }}">{{ $changeLabel ?? 'Bukan data Anda? Ganti PN' }}</a>
    </p>
</aside>