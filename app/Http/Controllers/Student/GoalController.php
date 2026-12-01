<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CompetencyMastery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        return view('student.goals', [
            'student' => $student,
            'goals' => $student->goals()->with('competency:id,name', 'creator:id,name')
                ->orderByRaw("case status when 'active' then 0 when 'achieved' then 1 else 2 end")->latest()->get(),
            'masteryMap' => CompetencyMastery::where('student_profile_id', $student->id)->pluck('mastery', 'competency_id')->all(),
            'competencies' => \App\Models\Competency::query()
                ->whereIn('education_level', ['umum', $student->education_level])->orderBy('subject')->orderBy('name')->get(),
        ]);
    }
}
