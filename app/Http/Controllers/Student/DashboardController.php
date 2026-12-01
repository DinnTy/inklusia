<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Learning\GamificationService;
use App\Services\Learning\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Beranda belajar siswa: rekomendasi adaptif (dengan alasan), lanjutkan belajar, target, dan usaha.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, RecommendationService $recommendations, GamificationService $gamification): View
    {
        $student = $request->user()->studentProfile?->load('preferredFormat', 'school');

        if (! $student) {
            return view('student.no-profile');
        }

        $activities = $student->activities()->with('teacher:id,name')
            ->with(['submissions' => fn ($q) => $q->where('student_profile_id', $student->id)])
            ->orderByRaw('due_at IS NULL, due_at asc')->get();
        $pending = $activities->filter(fn ($a) => $a->submissions->isEmpty() || $a->submissions->first()->status === 'needs_revision');

        return view('student.dashboard', [
            'student' => $student,
            'recommendations' => $recommendations->current($student),
            'continue' => $student->materialProgress()->where('status', 'in_progress')
                ->with('material:id,title,slug,subject')->latest('last_seen_at')->take(3)->get()
                ->filter(fn ($p) => $p->material),
            'goals' => $student->goals()->where('status', 'active')->with('competency:id,name')->latest()->take(3)->get(),
            'masteryMap' => $student->masteries()->pluck('mastery', 'competency_id')->all(),
            'pending' => $pending->take(4),
            'pendingCount' => $pending->count(),
            'stats' => [
                'points' => $student->totalPoints(),
                'streak' => $gamification->currentStreak($student),
                'completed' => $student->materialProgress()->where('status', 'completed')->count(),
                'achievements' => $student->achievements()->count(),
            ],
            'latestAchievement' => $student->achievements()->orderByPivot('awarded_at', 'desc')->first(),
            'formatCodes' => $student->rankedFormatCodes(),
            'tips' => [
                'Halo! Aku Inko. Tekan aku kalau butuh semangat!',
                'Setiap rekomendasi punya alasan. Baca alasannya, ya!',
                'Tombol "Dengarkan" bisa membacakan materi untukmu.',
                'Istirahat sebentar setelah belajar 20 menit itu bagus, lho!',
                'Tidak apa-apa salah. Yang penting terus mencoba!',
            ],
        ]);
    }
}
