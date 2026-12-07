<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'action' => (string) $request->query('action'),
            'admin' => (string) $request->query('admin'),
            'from' => $this->validDate((string) $request->query('from')),
            'to' => $this->validDate((string) $request->query('to')),
        ];

        $logs = ActivityLog::query()
            ->with('admin')
            ->when($filters['q'] !== '', function (Builder $query) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('description', 'like', $term)
                        ->orWhere('admin_name', 'like', $term)
                        ->orWhere('ip_address', 'like', $term);
                });
            })
            ->when($filters['action'] !== '', fn (Builder $query) => $query->where('action', $filters['action']))
            ->when(ctype_digit($filters['admin']), fn (Builder $query) => $query->where('admin_id', (int) $filters['admin']))
            ->when($filters['from'] !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'] !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'hasFilter' => $filters['q'] !== ''
                || $filters['action'] !== ''
                || $filters['admin'] !== ''
                || $filters['from'] !== ''
                || $filters['to'] !== '',
            'actionOptions' => ActivityLog::query()
                ->select('action')
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
            'adminOptions' => Admin::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(ActivityLog $activityLog): View
    {
        return view('admin.logs.show', [
            'log' => $activityLog->load('admin'),
        ]);
    }

    private function validDate(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }
}
