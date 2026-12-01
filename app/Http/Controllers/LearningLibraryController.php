<?php

namespace App\Http\Controllers;

use App\Models\LearningCategory;
use App\Models\LearningFormat;
use App\Models\LearningMaterial;
use App\Models\LearningNeed;
use App\Models\MaterialAccessLog;
use App\Models\MaterialFormat;
use App\Models\SignLanguageVideo;
use App\Services\Learning\MaterialProgressService;
use App\Support\EducationLevel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LearningLibraryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only([
            'q', 'subject', 'level', 'category', 'format', 'need'
        ]);

        $user = $request->user();

        $materials = LearningMaterial::visibleTo($user)
            ->filter($filters)
            ->with([
                'category',
                'formats',
                'author:id,name',
                'learningNeeds',
            ])
            ->latest('published_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('learning.index', [
            'materials' => $materials,
            'progressMap' => $user->isStudent() && $user->studentProfile
                ? $user->studentProfile->materialProgress()
                    ->whereIn(
                        'learning_material_id',
                        $materials->pluck('id')
                    )
                    ->pluck('status', 'learning_material_id')
                    ->all()
                : [],
            'filters' => $filters,
            'categories' => LearningCategory::orderBy('name')->get(),
            'formats' => LearningFormat::content()->get(),
            'needs' => LearningNeed::query()
                ->withCount([
                    'materials' => fn ($q) => $q->visibleTo($user)
                ])
                ->orderBy('name')
                ->get(),
            'myNeedIds' => $this->relevantNeedIds($user),
            'subjects' => LearningMaterial::visibleTo($user)
                ->distinct()
                ->orderBy('subject')
                ->pluck('subject'),
            'levels' => EducationLevel::MATERIAL,
        ]);
    }

    public function show(
        Request $request,
        LearningMaterial $material,
        MaterialProgressService $progressService
    ): View {
        $this->authorize('view', $material);

        $user = $request->user();

        $material->load([
            'formats.format',
            'category',
            'author:id,name',
            'learningNeeds',
            'competencies:id,name',
            'signLanguageVideos',
        ]);

        $student = $user->isStudent()
            ? $user->studentProfile
            : null;

        $ranked = $student
            ? $student->rankedFormatCodes()
            : [];

        $rankOf = fn (string $code) =>
            ($i = array_search($code, $ranked, true)) === false
                ? 99
                : $i;

        $formats = $material->formats
            ->sortBy(fn (MaterialFormat $f) => [
                $rankOf($f->format->code),
                $f->id,
            ])
            ->values();

        $preferred = $request->query('format');

        $active = (
            $preferred
                ? $formats->first(
                    fn ($f) => $f->format->code === $preferred
                )
                : null
        ) ?? $formats->first();

        $mode = $request->query('mode');

        if (! in_array($mode, ['full', 'simple', 'steps'], true)) {
            $mode = match (true) {
                $student?->prefers_step_by_step
                    && count($material->stepList()) > 0 => 'steps',

                $student?->prefers_simplified_text
                    && $material->hasSimplified() => 'simple',

                default => 'full',
            };
        }

        if ($student) {
            MaterialAccessLog::create([
                'learning_material_id' => $material->id,
                'student_profile_id' => $student->id,
                'learning_format_id' => $active?->learning_format_id,
                'accessed_at' => now(),
            ]);
        }

        $progress = $student
            ? $progressService->open(
                $student,
                $material,
                $active?->learning_format_id
            )
            : null;

        $activities = $student
            ? $material->activities()
                ->whereHas(
                    'students',
                    fn ($q) => $q->whereKey($student->id)
                )
                ->get()
            : collect();

        $quizzes = $student
            ? $material->quizzes()
                ->visibleToStudents([$student->id])
                ->whereHas('questions')
                ->get()
            : $material->quizzes()
                ->visibleTo($user)
                ->get();

        return view('learning.show', compact(
            'material',
            'formats',
            'active',
            'activities',
            'mode',
            'progress',
            'quizzes',
            'student'
        ));
    }

    public function complete(
        Request $request,
        LearningMaterial $material,
        MaterialProgressService $progressService
    ): RedirectResponse {
        $this->authorize('view', $material);

        $student = $request->user()->studentProfile;

        abort_unless(
            $request->user()->isStudent() && $student,
            403
        );

        $result = $progressService->complete($student, $material);

        $msg = $result['points'] > 0
            ? "Materi selesai! +{$result['points']} poin untuk usahamu."
            : 'Materi ditandai selesai.';

        if ($result['achievements']->isNotEmpty()) {
            $msg .= ' Pencapaian baru: '
                . $result['achievements']->pluck('name')->implode(', ')
                . '!';
        }

        app(
            \App\Services\Learning\RecommendationService::class
        )->refresh($student);

        return back()->with('success', $msg);
    }

    public function heartbeat(
        Request $request,
        LearningMaterial $material,
        MaterialProgressService $progressService
    ): JsonResponse {
        $student = $request->user()->studentProfile;

        if (! $request->user()->isStudent() || ! $student) {
            return response()->json(['tracked' => false]);
        }

        $this->authorize('view', $material);

        $seconds = (int) $request->validate([
            'seconds' => [
                'required',
                'integer',
                'min:0',
                'max:600',
            ],
        ])['seconds'];

        return response()->json([
            'tracked' => true,
            'seconds' => $progressService->heartbeat(
                $student,
                $material,
                $seconds
            ),
        ]);
    }

    private function relevantNeedIds($user): array
    {
        if (! $user->isStudent() && ! $user->isParent()) {
            return [];
        }

        return LearningNeed::query()
            ->whereHas(
                'students',
                fn ($q) => $q->whereIn(
                    'student_profiles.id',
                    $user->relatedStudentIds() ?: [0]
                )
            )
            ->pluck('id')
            ->all();
    }

    /**
     * Streaming file materi privat.
     */
    public function file(
        Request $request,
        LearningMaterial $material,
        MaterialFormat $format
    ): BinaryFileResponse {
        $this->authorize('view', $material);

        abort_unless(
            $format->learning_material_id === $material->id,
            404
        );

        $path = $request->boolean('caption')
            ? $format->caption_path
            : $format->file_path;

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404
        );

        $headers = [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('caption')) {
            $headers['Content-Type'] = 'text/vtt; charset=utf-8';
        }

        $response = response()->file(
            Storage::disk('local')->path($path),
            $headers
        );

        if ($request->boolean('download')) {
            $response->setContentDisposition(
                'attachment',
                $format->original_name ?: basename($path)
            );
        }

        return $response;
    }

    /**
     * Streaming video BISINDO/SIBI beserta subtitle WebVTT.
     */
    public function signLanguageFile(
        Request $request,
        LearningMaterial $material,
        SignLanguageVideo $signLanguageVideo
    ): BinaryFileResponse {
        $this->authorize('view', $material);

        abort_unless(
            $signLanguageVideo->learning_material_id === $material->id,
            404
        );

        abort_unless($signLanguageVideo->is_active, 404);

        $isCaption = $request->boolean('caption');

        $path = $isCaption
            ? $signLanguageVideo->caption_path
            : $signLanguageVideo->video_path;

        abort_unless(
            $path && Storage::disk('local')->exists($path),
            404
        );

        $headers = [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($isCaption) {
            $headers['Content-Type'] = 'text/vtt; charset=utf-8';
        }

        return response()->file(
            Storage::disk('local')->path($path),
            $headers
        );
    }
}
