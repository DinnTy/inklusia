<?php

namespace App\Http\Controllers;

use App\Models\AiConversation;
use App\Models\LearningMaterial;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiContext;
use App\Services\Learning\RecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Tanya Inko" — AI Learning Assistant untuk siswa.
 */
class AssistantController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403);

        $material = $this->material($request);
        $conversation = $this->conversation($request, $material, create: false);

        return view('student.assistant', [
            'material' => $material,
            'conversation' => $conversation,
            'messages' => $conversation?->messages()->latest('id')->take(30)->get()->reverse()->values() ?? collect(),
            'recent' => AiConversation::where('user_id', $request->user()->id)->with('material:id,title,slug')->latest('updated_at')->take(6)->get(),
            'driver' => app(AiAssistant::class)->driver()->name(),
        ]);
    }

    public function message(Request $request, AiAssistant $assistant, RecommendationService $recs): JsonResponse
    {
        $user = $request->user();
        $student = $user->studentProfile;
        abort_unless($student, 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'material' => ['nullable', 'string', 'max:200'],
            'attempt_id' => ['nullable', 'integer'],
            'question_id' => ['nullable', 'integer'],
        ]);

        $key = 'ai:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('inklusia.ai.messages_per_minute', 15))) {
            return response()->json(['reply' => 'Pelan-pelan ya, aku butuh jeda sebentar. Coba lagi dalam satu menit.', 'intent' => 'rate_limited'], 429);
        }
        RateLimiter::hit($key, 60);

        $material = $this->material($request);

        // Konteks soal hanya diterima dari percobaan milik siswa sendiri yang masih berjalan.
        $question = null;
        if (! empty($data['attempt_id']) && ! empty($data['question_id'])) {
            $attempt = QuizAttempt::whereKey($data['attempt_id'])->where('student_profile_id', $student->id)->whereNull('finished_at')->first();
            $question = $attempt ? QuizQuestion::where('quiz_id', $attempt->quiz_id)->find($data['question_id']) : null;
            $material ??= $attempt?->quiz?->material;
        }

        $context = new AiContext(
            student: $student,
            material: $material?->loadMissing('formats'),
            question: $question,
            recommendations: $recs->current($student, 3)->map(fn ($r) => [
                'title' => $r->recommendable->title, 'reasons' => $r->reasons,
            ])->all(),
        );

        $conversation = $this->conversation($request, $material, create: true);
        $reply = $assistant->converse($user, $conversation, $data['message'], $context);

        return response()->json(['reply' => $reply->content, 'intent' => $reply->intent, 'driver' => $reply->driver]);
    }

    private function material(Request $request): ?LearningMaterial
    {
        $slug = $request->input('material', $request->query('material'));
        if (! $slug) {
            return null;
        }
        $material = LearningMaterial::where('slug', $slug)->first();

        return $material && $request->user()->can('view', $material) ? $material : null;
    }

    private function conversation(Request $request, ?LearningMaterial $material, bool $create): ?AiConversation
    {
        $query = AiConversation::where('user_id', $request->user()->id)
            ->where('learning_material_id', $material?->id)
            ->where('updated_at', '>=', now()->subDay())->latest('updated_at');

        $existing = $query->first();
        if ($existing || ! $create) {
            return $existing;
        }

        return AiConversation::create([
            'user_id' => $request->user()->id,
            'student_profile_id' => $request->user()->studentProfile?->id,
            'learning_material_id' => $material?->id,
            'title' => $material ? Str::limit($material->title, 170) : 'Tanya Inko',
        ]);
    }
}
