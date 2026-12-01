<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\LearningActivity;
use App\Models\LearningSubmission;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $teacher = $request->user()->load('teacherProfile.school');

        $stats = [
            'students' => $teacher->assignedStudents()->count(),
            'materials' => $teacher->materials()->count(),
            'activities' => $teacher->activities()->count(),
            'to_review' => LearningSubmission::whereHas('activity', fn ($q) => $q->where('teacher_id', $teacher->id))
                ->where('status', 'submitted')->count(),
            'consultations' => Consultation::where('teacher_id', $teacher->id)->where('status', '!=', 'closed')->count(),
        ];

        // Siswa yang mungkin butuh dukungan: kompetensi < 50% atau belum aktif 7 hari (data nyata, tanpa label).
        $studentIds = $teacher->relatedStudentIds();
        $weak = \App\Models\CompetencyMastery::whereIn('student_profile_id', $studentIds ?: [0])
            ->where('mastery', '<', \App\Models\CompetencyMastery::DEVELOPING)
            ->where('evidence_count', '>=', \App\Models\CompetencyMastery::MIN_EVIDENCE)
            ->with('competency:id,name', 'student:id,full_name,nickname')->orderBy('mastery')->take(6)->get();
        $activeRecently = \App\Models\MaterialAccessLog::whereIn('student_profile_id', $studentIds ?: [0])
            ->where('accessed_at', '>=', now()->subDays(7))->distinct()->pluck('student_profile_id')
            ->merge(\App\Models\QuizAttempt::whereIn('student_profile_id', $studentIds ?: [0])->where('started_at', '>=', now()->subDays(7))->pluck('student_profile_id'))
            ->unique()->all();
        $inactive = \App\Models\StudentProfile::whereIn('id', array_diff($studentIds, $activeRecently))->orderBy('full_name')->take(6)->get(['id', 'full_name', 'nickname']);

        $stats['quizzes'] = \App\Models\Quiz::where('author_id', $teacher->id)->count();

        return view('teacher.dashboard', [
            'weak' => $weak,
            'inactive' => $inactive,
            'teacher' => $teacher,
            'stats' => $stats,
            'students' => $teacher->assignedStudents()->with('school:id,name', 'preferredFormat')->take(6)->get(),
            'pendingSubmissions' => LearningSubmission::with(['activity:id,title', 'student:id,full_name'])
                ->whereHas('activity', fn ($q) => $q->where('teacher_id', $teacher->id))
                ->where('status', 'submitted')->latest('submitted_at')->take(5)->get(),
            'consultations' => Consultation::with(['parent:id,name', 'student:id,full_name'])
                ->where('teacher_id', $teacher->id)->where('status', '!=', 'closed')
                ->latest('last_message_at')->take(5)->get(),
            'upcoming' => LearningActivity::where('teacher_id', $teacher->id)
                ->where('due_at', '>=', now())->orderBy('due_at')->take(5)->withCount('students', 'submissions')->get(),
        ]);
    }
}
