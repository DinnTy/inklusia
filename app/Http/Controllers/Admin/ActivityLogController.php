<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $logs = ActivityLog::with('user:id,name,email')
            ->when($filters['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', $a.'%'))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where('description', 'like', "%{$t}%"))
            ->latest('created_at')
            ->paginate(25)->withQueryString();

        $summary = ActivityLog::selectRaw('action, COUNT(*) as total')
            ->groupBy('action')->orderByDesc('total')->take(10)->pluck('total', 'action');

        $actionGroups = ActivityLog::query()->distinct()->pluck('action')
            ->map(fn (string $a) => Str::before($a, '.'))->unique()->sort()->values();

        return view('admin.logs.index', compact('logs', 'filters', 'summary', 'actionGroups'));
    }
}
