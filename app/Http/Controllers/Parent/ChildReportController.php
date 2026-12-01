<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Services\Learning\HomeSupportAdvisor;
use App\Services\Learning\ProgressSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Laporan perkembangan yang dapat dicetak / disimpan sebagai PDF dari browser.
 * Isinya hanya data nyata dari platform pada periode yang dipilih.
 */
class ChildReportController extends Controller
{
    public function __invoke(Request $request, StudentProfile $child, ProgressSummary $summary, HomeSupportAdvisor $advisor): View
    {
        $this->authorize('update', $child);
        $days = (int) ($request->validate(['days' => ['nullable', 'integer', 'in:7,30,90']])['days'] ?? 30);
        $since = now()->subDays($days)->startOfDay();

        $notes = $child->progressNotes()->where('visible_to_parent', true)->where('observed_on', '>=', $since)
            ->with('teacher:id,name', 'competency:id,name')->latest('observed_on')->get();
        $data = $summary->for($child);

        return view('parent.children.report', [
            'child' => $child->load('school', 'teachers:id,name'),
            'days' => $days,
            'since' => $since,
            'summary' => $data,
            'notes' => $notes,
            'completedInPeriod' => $data['completed']->filter(fn ($p) => $p->completed_at && $p->completed_at >= $since),
            'attemptsInPeriod' => $data['attempts']->filter(fn ($a) => $a->finished_at >= $since),
            'minutesInPeriod' => (int) round((
                $child->accessLogs()->where('accessed_at', '>=', $since)->sum('duration_seconds')
                + $child->quizAttempts()->where('finished_at', '>=', $since)->sum('duration_seconds')
            ) / 60),
            'homeSupport' => $advisor->for($child, $notes, $data),
        ]);
    }
}
