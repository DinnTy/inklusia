<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Services\Learning\GamificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function __invoke(Request $request, GamificationService $gamification): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        $owned = $student->achievements()->get()->keyBy('id');

        return view('student.achievements', [
            'achievements' => Achievement::orderBy('criteria_type')->orderBy('criteria_value')->get(),
            'owned' => $owned,
            'progress' => Achievement::pluck('criteria_type')->unique()
                ->mapWithKeys(fn ($t) => [$t => $gamification->metricFor($student, $t)])->all(),
            'points' => $student->totalPoints(),
            'history' => $student->pointTransactions()->latest('created_at')->take(15)->get(),
            'streak' => $gamification->currentStreak($student),
        ]);
    }
}
