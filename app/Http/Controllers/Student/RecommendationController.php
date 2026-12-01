<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningRecommendation;
use App\Services\Learning\RecommendationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    public function index(Request $request, RecommendationService $service): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        return view('student.recommendations', [
            'student' => $student,
            'recommendations' => $service->current($student, 12),
        ]);
    }

    public function refresh(Request $request, RecommendationService $service): RedirectResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);
        $service->refresh($student, 12);

        return back()->with('success', 'Rekomendasi diperbarui berdasarkan perkembangan terbarumu.');
    }

    public function dismiss(Request $request, LearningRecommendation $recommendation): RedirectResponse
    {
        abort_unless($recommendation->student_profile_id === $request->user()->studentProfile?->id, 403);
        $recommendation->update(['status' => 'dismissed']);

        return back()->with('success', 'Oke, rekomendasi itu disembunyikan untuk sementara.');
    }
}
