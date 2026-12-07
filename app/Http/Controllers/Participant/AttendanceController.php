<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\AttendanceLookupRequest;
use App\Models\Attendance;
use App\Models\Participant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AttendanceController extends Controller
{
    public function create(): View
    {
        return view('participant.attendance.form');
    }

    /**
     * Cocokkan PN dengan data peserta, lalu arahkan ke halaman konfirmasi.
     * Kehadiran belum dicatat sampai peserta menekan tombol konfirmasi.
     */
    public function store(AttendanceLookupRequest $request): RedirectResponse
    {
        $personalNumber = (string) $request->validated()['personal_number'];

        $participant = Participant::query()
            ->where('personal_number', $personalNumber)
            ->first();

        if (! $participant) {
            return redirect()
                ->route('attendance.form')
                ->withInput()
                ->with('pn_not_found', $personalNumber);
        }

        $request->session()->regenerate();
        $request->session()->put('attendance_participant_id', $participant->id);

        if ($attendance = $participant->attendance) {
            $request->session()->put('attendance_id', $attendance->id);

            return redirect()
                ->route('attendance.success')
                ->with('info', 'Kehadiran Anda sudah tercatat sebelumnya.');
        }

        return redirect()->route('attendance.confirm');
    }

    public function confirm(Request $request): View|RedirectResponse
    {
        $participant = $this->participantFromSession($request);

        if (! $participant) {
            return redirect()
                ->route('attendance.form')
                ->with('info', 'Silakan masukkan PN terlebih dahulu untuk mencatat kehadiran.');
        }

        if ($attendance = $participant->attendance) {
            $request->session()->put('attendance_id', $attendance->id);

            return redirect()
                ->route('attendance.success')
                ->with('info', 'Kehadiran Anda sudah tercatat sebelumnya.');
        }

        return view('participant.attendance.confirm', [
            'participant' => $participant,
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $participant = $this->participantFromSession($request);

        if (! $participant) {
            return redirect()
                ->route('attendance.form')
                ->with('info', 'Silakan masukkan PN terlebih dahulu untuk mencatat kehadiran.');
        }

        $attendance = $participant->attendance;

        if (! $attendance) {
            try {
                $attendance = Attendance::create([
                    'participant_id' => $participant->id,
                    'checked_in_at' => now(),
                    'method' => Attendance::METHOD_SELF,
                    'ip_address' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 490),
                ]);
            } catch (QueryException) {
                // Dua permintaan hampir bersamaan: pakai catatan yang sudah ada.
                $attendance = Attendance::query()
                    ->where('participant_id', $participant->id)
                    ->first();
            }
        }

        if (! $attendance) {
            return redirect()
                ->route('attendance.form')
                ->with('error', 'Kehadiran belum dapat dicatat. Silakan coba lagi atau hubungi panitia.');
        }

        $request->session()->put('attendance_id', $attendance->id);

        return redirect()
            ->route('attendance.success')
            ->with('success', 'Kehadiran Anda berhasil dicatat.');
    }

    public function success(Request $request): View|RedirectResponse
    {
        $attendance = Attendance::query()
            ->with('participant')
            ->find($request->session()->get('attendance_id'));

        if (! $attendance || ! $attendance->participant) {
            return redirect()
                ->route('attendance.form')
                ->with('info', 'Silakan masukkan PN untuk mencatat kehadiran.');
        }

        return view('participant.attendance.success', [
            'attendance' => $attendance,
            'participant' => $attendance->participant,
        ]);
    }

    private function participantFromSession(Request $request): ?Participant
    {
        $participantId = $request->session()->get('attendance_participant_id');

        if (! $participantId) {
            return null;
        }

        return Participant::query()->find($participantId);
    }
}
