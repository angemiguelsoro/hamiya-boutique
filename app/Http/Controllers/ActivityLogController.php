<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Journal des activités (super admin uniquement). */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $day = null;
        if (is_string($request->query('jour')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('jour'))) {
            $day = Carbon::createFromFormat('Y-m-d', $request->query('jour'))->startOfDay();
        }

        $logs = ActivityLog::query()
            ->when($day, fn ($q) => $q->whereBetween('created_at', [$day, $day->copy()->endOfDay()]))
            ->when($request->filled('utilisateur'), fn ($q) => $q->where('user_id', $request->utilisateur))
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->action))
            ->when($request->filled('element'), fn ($q) => $q->where('subject_type', $request->element))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(50)->withQueryString();

        return view('activity.index', [
            'logs' => $logs,
            'byDay' => $logs->getCollection()->groupBy(fn ($l) => $l->created_at->toDateString()),
            'day' => $day,
            'users' => User::orderBy('name')->get(),
            'todayCounts' => ActivityLog::whereDate('created_at', now()->toDateString())
                ->selectRaw('action, COUNT(*) as n')->groupBy('action')->pluck('n', 'action'),
        ]);
    }
}
