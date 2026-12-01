<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgressNoteResource;
use App\Models\StudentProfile;
use App\Support\ProgressChart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentProgressController extends Controller
{
    /** GET /api/students/{id}/progress */
    public function __invoke(Request $request, StudentProfile $student): JsonResponse
    {
        $this->authorize('viewProgress', $student);
        $user = $request->user();

        $notes = $student->progressNotes()
            ->when($user->id === $student->parent_id, fn ($q) => $q->where('visible_to_parent', true))
            ->when($user->id === $student->user_id, fn ($q) => $q->where('visible_to_student', true))
            ->with('teacher:id,name')->latest('observed_on')->get();

        $submissions = $student->submissions()
            ->when($user->isTeacher(), fn ($q) => $q->whereHas('activity', fn ($a) => $a->where('teacher_id', $user->id)))
            ->with('activity:id,title,max_score')->latest('submitted_at')->get();

        return response()->json([
            'data' => [
                'student' => ['id' => $student->id, 'full_name' => $student->full_name, 'education_level' => $student->levelLabel()],
                'summary' => [
                    'activities_assigned' => $student->activities()->count(),
                    'submissions' => $submissions->count(),
                    'completed' => $submissions->where('status', 'completed')->count(),
                    'materials_accessed' => $student->accessLogs()->count(),
                ],
                'notes' => ProgressNoteResource::collection($notes),
                'submissions' => $submissions->map(fn ($s) => [
                    'id' => $s->id,
                    'activity' => $s->activity?->title,
                    'status' => $s->status,
                    'status_label' => $s->statusLabel(),
                    'score' => $s->score,
                    'score_percent' => $s->scorePercent(),
                    'feedback' => $s->feedback,
                    'submitted_at' => $s->submitted_at?->toIso8601String(),
                ]),
                'chart' => ProgressChart::build($notes, $submissions),
            ],
        ]);
    }
}
