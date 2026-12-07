<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\StoreParticipantRequest;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('participant.register');
    }

    /**
     * Peserta hanya memasukkan PN. Jika PN terdaftar, identitas diambil
     * dari data panitia. Jika tidak ditemukan, peserta tidak dapat
     * melanjutkan dan diminta menghubungi panitia.
     */
    public function store(StoreParticipantRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $participant = Participant::query()
            ->where('personal_number', $data['personal_number'])
            ->first();

        if (! $participant) {
            return redirect()
                ->route('participant.register')
                ->withInput()
                ->with('pn_not_found', $data['personal_number']);
        }

        return $this->resumeParticipant($request, $participant);
    }

    private function resumeParticipant(Request $request, Participant $participant): RedirectResponse
    {
        $this->establishParticipantSession($request, $participant);

        if ($participant->hasConsented()) {
            $activeVersion = StatementVersion::query()->active()->first();

            $hasActiveConsent = $activeVersion
                && $participant->consents()
                    ->where('statement_version_id', $activeVersion->id)
                    ->exists();

            return redirect()
                ->route('participant.statement')
                ->with('info', match (true) {
                    ! $activeVersion => 'Surat pernyataan belum tersedia. Silakan hubungi panitia.',
                    $hasActiveConsent => 'Anda sudah menyetujui surat pernyataan ini. Dokumen dapat diunduh pada halaman berikutnya.',
                    default => 'Surat pernyataan telah diperbarui. Silakan baca dan berikan persetujuan kembali.',
                });
        }

        return redirect()
            ->route('participant.statement')
            ->with('success', 'Data peserta ditemukan. Silakan baca surat pernyataan.');
    }

    /**
     * Memulai sesi peserta dengan ID sesi baru untuk mencegah session
     * fixation. Data sesi lain tetap dipertahankan oleh regenerate().
     */
    private function establishParticipantSession(Request $request, Participant $participant): void
    {
        $request->session()->regenerate();
        $request->session()->put('participant_id', $participant->id);
    }
}
