<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ProgressNoteRequest;
use App\Models\LearningProgress;
use App\Models\StudentProfile;
use App\Services\Learning\MasteryService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProgressNoteController extends Controller
{
    public function create(StudentProfile $student): View
    {
        $this->authorize('writeProgress', $student);

        return view('teacher.progress.form', [
            'student' => $student,
            'note' => new LearningProgress(['observed_on' => now(), 'achievement_level' => 2, 'visible_to_parent' => true]),
            'competencies' => \App\Models\Competency::orderBy('subject')->orderBy('name')->get(),
        ]);
    }

    public function store(ProgressNoteRequest $request, StudentProfile $student): RedirectResponse
    {
        $note = $student->progressNotes()->create($request->validated() + ['teacher_id' => $request->user()->id]);
        ActivityLogger::log('progress.created', 'Menambah catatan perkembangan siswa', $note);
        $this->refreshMastery($student, $note->competency_id);

        return redirect()->route('teacher.students.show', $student)->with('success', 'Catatan perkembangan tersimpan.');
    }

    public function edit(Request $request, StudentProfile $student, LearningProgress $note): View
    {
        $this->authorizeNote($request, $student, $note);

        return view('teacher.progress.form', [
            'student' => $student, 'note' => $note,
            'competencies' => \App\Models\Competency::orderBy('subject')->orderBy('name')->get(),
        ]);
    }

    public function update(ProgressNoteRequest $request, StudentProfile $student, LearningProgress $note): RedirectResponse
    {
        $this->authorizeNote($request, $student, $note);
        $previous = $note->competency_id;
        $note->update($request->validated());
        $this->refreshMastery($student, $note->competency_id, $previous);

        return redirect()->route('teacher.students.show', $student)->with('success', 'Catatan perkembangan diperbarui.');
    }

    public function destroy(Request $request, StudentProfile $student, LearningProgress $note): RedirectResponse
    {
        $this->authorizeNote($request, $student, $note);
        $competency = $note->competency_id;
        $note->delete();
        $this->refreshMastery($student, $competency);

        return redirect()->route('teacher.students.show', $student)->with('success', 'Catatan perkembangan dihapus.');
    }

    private function refreshMastery(StudentProfile $student, ?int ...$competencyIds): void
    {
        foreach (array_unique(array_filter($competencyIds)) as $id) {
            app(MasteryService::class)->recalculate($student, $id);
        }
    }

    private function authorizeNote(Request $request, StudentProfile $student, LearningProgress $note): void
    {
        $this->authorize('writeProgress', $student);
        abort_unless($note->student_profile_id === $student->id && $note->teacher_id === $request->user()->id, 403);
    }
}
