<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Consent;
use App\Models\OfficeUnit;
use App\Models\Participant;
use App\Models\StatementVersion;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $totalParticipants = Participant::query()->count();

        $approvedParticipants = Participant::query()
            ->whereHas('consents')
            ->count();

        $todayApprovals = Consent::query()
            ->whereDate('approved_at', today())
            ->count();

        $activeVersion = StatementVersion::query()->active()->first();

        $activeApproved = $activeVersion
            ? Participant::query()
                ->whereHas('consents', fn ($query) => $query->where('statement_version_id', $activeVersion->id))
                ->count()
            : 0;

        $latestConsents = Consent::query()
            ->with(['participant', 'statementVersion'])
            ->latest('approved_at')
            ->limit(8)
            ->get();

        $attendedParticipants = Attendance::query()->count();
        $attendancePercentage = $totalParticipants > 0
            ? round(($attendedParticipants / $totalParticipants) * 100, 1)
            : 0.0;

        return view('admin.dashboard', [
            'totalParticipants' => $totalParticipants,
            'approvedParticipants' => $approvedParticipants,
            'pendingParticipants' => max(0, $totalParticipants - $approvedParticipants),
            'todayApprovals' => $todayApprovals,
            'activeOfficeUnits' => OfficeUnit::query()->active()->count(),
            'activeVersion' => $activeVersion,
            'activeApproved' => $activeApproved,
            'oldVersionOnly' => max(0, $approvedParticipants - $activeApproved),
            'latestConsents' => $latestConsents,
            'attendedParticipants' => $attendedParticipants,
            'attendancePercentage' => $attendancePercentage,
        ]);
    }
}
