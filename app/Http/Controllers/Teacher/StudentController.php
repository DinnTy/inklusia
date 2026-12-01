<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\StudentProfile;
use App\Services\Learning\ProgressSummary;
use App\Support\ProgressChart;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = $request->user()->assignedStudents()
            ->with(['school:id,name', 'preferredFormat'])
            ->when($request->query('q'), fn ($q, $t) => $q->where('full_name', 'like', "%{$t}%"))
            ->orderBy('full_name')
            ->paginate(15)->withQueryString();

        return view('teacher.students.index', compact('students'));
    }

    public function show(Request $request, StudentProfile $student, ProgressSummary $summary): View
    {
        $this->authorize('view', $student);
        $teacher = $request->user();

        $student->load(['school', 'preferredFormat', 'learningNeeds']);
        $canSeePreferences = $teacher->can('viewPreferences', $student);

        $notes = $student->progressNotes()->with('teacher:id,name', 'competency:id,name')->latest('observed_on')->get();
        $submissions = $student->submissions()
            ->whereHas('activity', fn ($q) => $q->where('teacher_id', $teacher->id))
            ->with('activity')->latest('submitted_at')->get();
        $accessLogs = $student->accessLogs()->with(['material:id,title,slug', 'format'])->latest('accessed_at')->take(10)->get();

        return view('teacher.students.show', [
            'student' => $student,
            'canSeePreferences' => $canSeePreferences,
            'notes' => $notes,
            'submissions' => $submissions,
            'accessLogs' => $accessLogs,
            'chart' => ProgressChart::build($notes, $submissions),
            'summary' => $summary->for($student),
            'competencies' => \App\Models\Competency::orderBy('subject')->orderBy('name')->get(),
            'formatCodes' => $canSeePreferences ? $student->rankedFormatCodes() : [],
        ]);
    }
}
