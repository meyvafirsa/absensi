<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\ParticipantExportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $query = Participant::query()->with(['attendance', 'officeUnit']);
        $this->applyFilters($query, $filters);

        $participants = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $totalParticipants = Participant::query()->count();
        $attended = Attendance::query()->count();
        $notAttended = max(0, $totalParticipants - $attended);

        return view('admin.attendance.index', [
            'participants' => $participants,
            'filters' => $filters,
            'hasFilter' => $filters['q'] !== '' || $filters['status'] !== '',
            'totalParticipants' => $totalParticipants,
            'attended' => $attended,
            'notAttended' => $notAttended,
            'percentage' => $totalParticipants > 0
                ? round(($attended / $totalParticipants) * 100, 1)
                : 0.0,
        ]);
    }

    /**
     * Panitia dapat menandai kehadiran manual bila peserta tidak membawa
     * ponsel atau QR tidak dapat dipindai.
     */
    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $request->merge([
            'personal_number' => trim((string) $request->input('personal_number')),
        ]);

        $data = $request->validate([
            'personal_number' => ['required', 'digits:8'],
        ], [
            'personal_number.required' => 'Personal Number wajib diisi.',
            'personal_number.digits' => 'Personal Number harus terdiri dari 8 digit angka.',
        ]);

        $participant = Participant::query()
            ->where('personal_number', $data['personal_number'])
            ->first();

        if (! $participant) {
            return back()
                ->withInput()
                ->with('error', 'PN '.$data['personal_number'].' tidak ditemukan. Periksa data peserta.');
        }

        $attendance = Attendance::query()->firstOrCreate(
            ['participant_id' => $participant->id],
            [
                'checked_in_at' => now(),
                'method' => Attendance::METHOD_MANUAL,
                'recorded_by_admin_id' => auth('admin')->id(),
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 490),
            ]
        );

        if (! $attendance->wasRecentlyCreated) {
            return back()->with('info', 'Peserta '.$participant->name.' sudah tercatat hadir.');
        }

        $logger->log(
            'attendance.manual',
            'Menandai kehadiran '.$participant->name.' ('.$participant->personal_number.') secara manual.',
            $attendance,
            [
                'participant_id' => $participant->id,
                'personal_number' => $participant->personal_number,
                'method' => Attendance::METHOD_MANUAL,
            ]
        );

        return back()->with('success', 'Kehadiran '.$participant->name.' berhasil dicatat.');
    }

    public function destroy(Attendance $attendance, ActivityLogger $logger): RedirectResponse
    {
        $participant = $attendance->participant;

        $attendance->delete();

        $logger->log(
            'attendance.deleted',
            'Membatalkan catatan kehadiran '
                .($participant?->name ?? 'peserta').' ('.($participant?->personal_number ?? '-').').',
            null,
            [
                'participant_id' => $participant?->id,
                'personal_number' => $participant?->personal_number,
            ]
        );

        return back()->with(
            'success',
            'Catatan kehadiran '.($participant?->name ?? 'peserta').' dibatalkan.'
        );
    }

    public function export(
        Request $request,
        ParticipantExportService $exporter,
        ActivityLogger $logger
    ): StreamedResponse {
        $filters = $this->filters($request);

        $logger->log(
            'attendance.exported',
            'Mengekspor data kehadiran peserta ke CSV.',
            null,
            ['filters' => array_filter($filters, fn ($value) => $value !== '')]
        );

        return $exporter->attendances($filters);
    }

    /**
     * @return array{q: string, status: string}
     */
    private function filters(Request $request): array
    {
        $status = (string) $request->query('status', '');

        return [
            'q' => trim((string) $request->query('q', '')),
            'status' => in_array($status, ['hadir', 'belum'], true) ? $status : '',
        ];
    }

    /**
     * @param  array{q: string, status: string}  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $query->when($filters['q'] !== '', function (Builder $inner) use ($filters): void {
            $term = '%'.$filters['q'].'%';

            $inner->where(function (Builder $nested) use ($term): void {
                $nested->where('name', 'like', $term)
                    ->orWhere('personal_number', 'like', $term)
                    ->orWhere('uker_code', 'like', $term)
                    ->orWhere('branch_office', 'like', $term);
            });
        })->when(
            $filters['status'] === 'hadir',
            fn (Builder $inner) => $inner->whereHas('attendance')
        )->when(
            $filters['status'] === 'belum',
            fn (Builder $inner) => $inner->whereDoesntHave('attendance')
        );
    }
}
