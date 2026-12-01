<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Learning\LearningPathService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Jalur belajarku (Personalized Learning Path). */
class PathController extends Controller
{
    public function __invoke(Request $request, LearningPathService $paths): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        return view('student.path', ['student' => $student, 'paths' => $paths->for($student)]);
    }
}
