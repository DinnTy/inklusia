<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\LearningFormat;
use App\Services\Learning\LearningStyleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Siswa mengatur sendiri gaya belajarnya (bagian dari Smart EduProfile).
 * Data identitas & persetujuan tetap hanya dapat diubah orang tua.
 */
class LearningStyleController extends Controller
{
    public function edit(Request $request, LearningStyleService $styles): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        return view('student.learning-style', [
            'student' => $student,
            'formats' => LearningFormat::orderBy('id')->get(),
            'ranks' => $styles->currentRanks($student),
        ]);
    }

    public function update(Request $request, LearningStyleService $styles): RedirectResponse
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        $request->merge([
            'prefers_simplified_text' => $request->boolean('prefers_simplified_text'),
            'prefers_step_by_step' => $request->boolean('prefers_step_by_step'),
        ]);
        $styles->sync($student, $request->validate(LearningStyleService::rules()));
        app(\App\Services\Learning\RecommendationService::class)->refresh($student);

        return redirect()->route('student.learning-style.edit')->with('success', 'Gaya belajarmu disimpan. Rekomendasi sudah disesuaikan.');
    }
}
