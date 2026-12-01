<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Learning\ProgressSummary;
use App\Support\ProgressChart;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgressController extends Controller
{
    public function __invoke(Request $request, ProgressSummary $summary): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403, 'Profil siswa belum terhubung.');

        if (! $request->user()->can('viewProgress', $student)) {
            return view('student.progress', ['allowed' => false, 'student' => $student]);
        }

        $notes = $student->progressNotes()->where('visible_to_student', true)->with('teacher:id,name', 'competency:id,name')->latest('observed_on')->get();
        $submissions = $student->submissions()->with('activity:id,title,max_score')->latest('submitted_at')->get();

        return view('student.progress', [
            'allowed' => true,
            'student' => $student,
            'notes' => $notes,
            'chart' => ProgressChart::build($notes, $submissions),
            'completed' => $submissions->where('status', 'completed')->count(),
            'summary' => $summary->for($student),
        ]);
    }
}
