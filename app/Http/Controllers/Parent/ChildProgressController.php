<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Services\Learning\HomeSupportAdvisor;
use App\Services\Learning\ProgressSummary;
use App\Support\ProgressChart;
use Illuminate\View\View;

/**
 * Parent Connect — Smart Progress Tracker untuk orang tua.
 */
class ChildProgressController extends Controller
{
    public function __invoke(StudentProfile $child, ProgressSummary $summary, HomeSupportAdvisor $advisor): View
    {
        $this->authorize('update', $child);

        $notes = $child->progressNotes()->where('visible_to_parent', true)->with('teacher:id,name', 'competency:id,name')->latest('observed_on')->get();
        $submissions = $child->submissions()->with('activity.teacher:id,name')->latest('submitted_at')->get();
        $activities = $child->activities()->with('teacher:id,name')->latest('due_at')->get();
        $accessLogs = $child->accessLogs()->with(['material:id,title,slug', 'format'])->latest('accessed_at')->take(15)->get();
        $data = $summary->for($child);

        return view('parent.children.progress', [
            'child' => $child,
            'notes' => $notes,
            'submissions' => $submissions,
            'activities' => $activities,
            'accessLogs' => $accessLogs,
            'chart' => ProgressChart::build($notes, $submissions),
            'summary' => $data,
            'homeSupport' => $advisor->for($child, $notes, $data),
            'competencies' => \App\Models\Competency::whereIn('education_level', ['umum', $child->education_level])->orderBy('subject')->orderBy('name')->get(),
            'completion' => [
                'assigned' => $activities->count(),
                'submitted' => $submissions->count(),
                'completed' => $submissions->where('status', 'completed')->count(),
            ],
        ]);
    }
}
