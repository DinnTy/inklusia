<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SubmissionRequest;
use App\Models\LearningActivity;
use App\Models\LearningSubmission;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403, 'Profil siswa belum terhubung.');

        $activities = $student->activities()
            ->with(['teacher:id,name', 'material:id,title,slug'])
            ->with(['submissions' => fn ($q) => $q->where('student_profile_id', $student->id)])
            ->orderByRaw('due_at IS NULL, due_at asc')
            ->paginate(12);

        return view('student.activities.index', compact('activities', 'student'));
    }

    public function show(Request $request, LearningActivity $activity): View
    {
        $this->authorize('submit', $activity);
        $student = $request->user()->studentProfile;
        $activity->load('teacher:id,name', 'material');
        $submission = $activity->submissions()->where('student_profile_id', $student->id)->first();

        return view('student.activities.show', compact('activity', 'submission', 'student'));
    }

    public function submit(SubmissionRequest $request, LearningActivity $activity): RedirectResponse
    {
        $student = $request->user()->studentProfile;
        $existing = LearningSubmission::where('learning_activity_id', $activity->id)
            ->where('student_profile_id', $student->id)->first();

        if ($existing?->status === 'completed') {
            return back()->withErrors(['answer' => 'Tugas ini sudah dinyatakan selesai oleh guru.']);
        }

        $data = [
            'answer' => $request->validated('answer'),
            'status' => 'submitted',
            'submitted_at' => now(),
        ];

        if ($request->hasFile('file')) {
            if ($existing?->file_path) {
                Storage::disk('local')->delete($existing->file_path);
            }
            $data['file_path'] = $request->file('file')->store('submissions/'.$student->id, 'local');
            $data['original_name'] = mb_substr($request->file('file')->getClientOriginalName(), 0, 250);
        }

        $submission = LearningSubmission::updateOrCreate(
            ['learning_activity_id' => $activity->id, 'student_profile_id' => $student->id],
            $data
        );

        ActivityLogger::log('submission.created', "Siswa mengumpulkan {$activity->title}", $submission);

        return redirect()->route('student.activities.show', $activity)->with('success', 'Jawaban berhasil dikirim. Hebat!')->with('celebrate', true);
    }
}
