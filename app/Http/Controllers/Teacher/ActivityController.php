<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ActivityRequest;
use App\Models\LearningActivity;
use App\Models\StudentProfile;
use App\Notifications\ActivityAssigned;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $activities = $request->user()->activities()
            ->with('material:id,title')
            ->withCount(['students', 'submissions', 'submissions as to_review_count' => fn ($q) => $q->where('status', 'submitted')])
            ->when($request->query('q'), fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
            ->latest()
            ->paginate(12)->withQueryString();

        return view('teacher.activities.index', compact('activities'));
    }

    public function create(Request $request): View
    {
        return view('teacher.activities.form', $this->formData($request, new LearningActivity([
            'type' => 'task', 'response_format' => 'any', 'max_score' => 100,
            'learning_material_id' => $request->integer('material') ?: null,
        ])));
    }

    public function store(ActivityRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $activity = DB::transaction(function () use ($data, $request) {
            $activity = LearningActivity::create(Arr::except($data, 'students') + ['teacher_id' => $request->user()->id]);
            $activity->students()->sync($data['students']);

            return $activity;
        });

        $this->notifyStudents($activity, $data['students']);
        ActivityLogger::log('activity.created', "Membuat aktivitas {$activity->title}", $activity);

        return redirect()->route('teacher.activities.show', $activity)->with('success', 'Aktivitas dibuat dan dikirim ke siswa.');
    }

    public function show(LearningActivity $activity): View
    {
        $this->authorize('update', $activity);
        $activity->load(['material', 'students', 'submissions.student']);
        $submissions = $activity->submissions->keyBy('student_profile_id');

        return view('teacher.activities.show', compact('activity', 'submissions'));
    }

    public function edit(Request $request, LearningActivity $activity): View
    {
        $this->authorize('update', $activity);
        $activity->load('students');

        return view('teacher.activities.form', $this->formData($request, $activity));
    }

    public function update(ActivityRequest $request, LearningActivity $activity): RedirectResponse
    {
        $this->authorize('update', $activity);
        $data = $request->validated();

        $changes = DB::transaction(function () use ($activity, $data) {
            $activity->update(Arr::except($data, 'students'));

            return $activity->students()->sync($data['students']);
        });

        $this->notifyStudents($activity, $changes['attached'] ?? []);

        return redirect()->route('teacher.activities.show', $activity)->with('success', 'Aktivitas diperbarui.');
    }

    public function destroy(LearningActivity $activity): RedirectResponse
    {
        $this->authorize('delete', $activity);
        $title = $activity->title;
        $activity->delete();
        ActivityLogger::log('activity.deleted', "Menghapus aktivitas {$title}");

        return redirect()->route('teacher.activities.index')->with('success', 'Aktivitas dihapus.');
    }

    private function formData(Request $request, LearningActivity $activity): array
    {
        return [
            'activity' => $activity,
            'materials' => $request->user()->materials()->orderBy('title')->get(['id', 'title']),
            'students' => $request->user()->assignedStudents()->orderBy('full_name')->get(),
        ];
    }

    private function notifyStudents(LearningActivity $activity, array $studentIds): void
    {
        $activity->loadMissing('teacher');
        StudentProfile::with('account', 'parent')->whereIn('id', $studentIds)->get()
            ->each(function (StudentProfile $s) use ($activity) {
                $s->account?->notify(new ActivityAssigned($activity));
                $s->parent?->notify(new ActivityAssigned($activity));
            });
    }
}
