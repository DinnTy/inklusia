<?php

namespace App\Http\Controllers;

use App\Models\Competency;
use App\Models\LearningGoal;
use App\Models\StudentProfile;
use App\Services\Learning\MasteryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Target belajar — dikelola orang tua, guru yang ditugaskan, atau siswa sendiri.
 */
class GoalController extends Controller
{
    public function store(Request $request, StudentProfile $student, MasteryService $mastery): RedirectResponse
    {
        $this->authorize('createFor', [LearningGoal::class, $student]);
        $data = $this->validated($request);

        $goal = $student->goals()->create($data + ['created_by' => $request->user()->id, 'status' => 'active']);

        // Bila kompetensi sudah dikuasai sesuai target, langsung tandai tercapai.
        if ($goal->competency_id && $record = $student->masteries()->where('competency_id', $goal->competency_id)->first()) {
            $mastery->checkGoals($student, $record);
        }

        return back()->with('success', 'Target belajar ditambahkan.');
    }

    public function update(Request $request, LearningGoal $goal): RedirectResponse
    {
        $this->authorize('update', $goal);

        if ($request->has('status') && count($request->except(['_token', '_method'])) === 1) {
            $status = $request->validate(['status' => ['required', Rule::in(array_keys(LearningGoal::STATUSES))]])['status'];
            $goal->update(['status' => $status, 'achieved_at' => $status === 'achieved' ? ($goal->achieved_at ?? now()) : null]);
        } else {
            $goal->update($this->validated($request));
        }

        return back()->with('success', 'Target belajar diperbarui.');
    }

    public function destroy(LearningGoal $goal): RedirectResponse
    {
        $this->authorize('delete', $goal);
        $goal->delete();

        return back()->with('success', 'Target belajar dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'competency_id' => ['nullable', 'integer', Rule::exists(Competency::class, 'id')],
            'target_mastery' => ['nullable', 'integer', 'between:50,100'],
            'target_date' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], ['title' => 'judul target', 'target_mastery' => 'target penguasaan', 'target_date' => 'tanggal target']);

        // Kolom target_mastery NOT NULL: isian kosong berarti memakai target bawaan 80%.
        $data['target_mastery'] = $data['target_mastery'] ?? 80;

        return $data;
    }
}
