<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConsultationMessageRequest;
use App\Http\Requests\ConsultationRequest;
use App\Http\Resources\ConsultationMessageResource;
use App\Http\Resources\ConsultationResource;
use App\Models\Consultation;
use App\Services\ConsultationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $service) {}

    /** GET /api/consultations — milik pengguna (orang tua atau guru). */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        abort_unless($user->isParent() || $user->isTeacher(), 403);
        $column = $user->isParent() ? 'parent_id' : 'teacher_id';

        $items = Consultation::where($column, $user->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->with(['parent:id,name', 'teacher:id,name', 'student:id,full_name'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '!=', $user->id)])
            ->latest('last_message_at')
            ->paginate(15);

        return ConsultationResource::collection($items);
    }

    /** POST /api/consultations — hanya orang tua kepada guru yang ditugaskan untuk anaknya. */
    public function store(ConsultationRequest $request): JsonResponse
    {
        $consultation = $this->service->open($request->user(), $request->validated());

        return (new ConsultationResource($consultation->load('parent', 'teacher', 'student', 'messages.sender')))
            ->additional(['message' => 'Konsultasi berhasil diajukan.'])
            ->response()->setStatusCode(201);
    }

    public function show(Request $request, Consultation $consultation): ConsultationResource
    {
        $this->authorize('view', $consultation);
        $this->service->markRead($consultation, $request->user());

        return new ConsultationResource($consultation->load('parent', 'teacher', 'student', 'messages.sender'));
    }

    public function message(ConsultationMessageRequest $request, Consultation $consultation): JsonResponse
    {
        $message = $this->service->reply($consultation, $request->user(), $request->validated('body'));

        return (new ConsultationMessageResource($message->load('sender')))
            ->additional(['message' => 'Pesan terkirim.'])
            ->response()->setStatusCode(201);
    }
}
