<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ReviewSubmissionRequest;
use App\Models\LearningSubmission;
use App\Notifications\SubmissionReviewed;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $submissions = LearningSubmission::query()
            ->whereHas('activity', fn ($q) => $q->where('teacher_id', $request->user()->id))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->with(['activity:id,title,max_score', 'student:id,full_name'])
            ->latest('submitted_at')
            ->paginate(15)->withQueryString();

        return view('teacher.submissions.index', compact('submissions'));
    }

    public function edit(LearningSubmission $submission): View
    {
        $this->authorize('review', $submission);
        $submission->load('activity.material', 'student.preferredFormat');

        return view('teacher.submissions.review', compact('submission'));
    }

    public function update(ReviewSubmissionRequest $request, LearningSubmission $submission): RedirectResponse
    {
        $submission->update($request->validated() + [
            'reviewed_at' => now(),
            'reviewed_by' => $request->user()->id,
        ]);

        $submission->load('activity', 'student.account', 'student.parent');
        $submission->student->account?->notify(new SubmissionReviewed($submission));
        $submission->student->parent?->notify(new SubmissionReviewed($submission));
        ActivityLogger::log('submission.reviewed', 'Meninjau pengumpulan tugas', $submission);

        return redirect()->route('teacher.activities.show', $submission->learning_activity_id)
            ->with('success', 'Umpan balik tersimpan dan dikirim ke siswa.');
    }

    /** Unduh lampiran jawaban (guru, siswa pemilik, orang tua). */
    public function file(LearningSubmission $submission): BinaryFileResponse
    {
        $this->authorize('view', $submission);
        abort_unless($submission->file_path && Storage::disk('local')->exists($submission->file_path), 404);

        return response()->download(Storage::disk('local')->path($submission->file_path), $submission->original_name ?: 'lampiran');
    }
}
