<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Services\Learning\TeacherInsightService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Analisis kompetensi (Learning Gap Analysis & Smart Teacher Insight) untuk siswa yang ditugaskan. */
class InsightController extends Controller
{
    public function __invoke(Request $request, TeacherInsightService $insight): View
    {
        return view('teacher.insight', $insight->for($request->user()));
    }
}
