<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Learning\ProgressSummary;
use App\Services\Learning\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ringkasan belajar hari ini (Learning Session Summary). */
class SessionController extends Controller
{
    public function __invoke(Request $request, ProgressSummary $summary, RecommendationService $recommendations): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        return view('student.today', [
            'session' => $summary->session($student),
            'next' => $recommendations->current($student, 3),
        ]);
    }
}
