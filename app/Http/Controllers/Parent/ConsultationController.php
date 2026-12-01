<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConsultationMessageRequest;
use App\Http\Requests\ConsultationRequest;
use App\Models\Consultation;
use App\Models\StudentTeacherAssignment;
use App\Notifications\ConsultationScheduled;
use App\Services\ConsultationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Teacher Connect — sisi orang tua.
 */
class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $service) {}

    public function index(Request $request): View
    {
        $consultations = Consultation::where('parent_id', $request->user()->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->with(['teacher:id,name', 'student:id,full_name', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '!=', $request->user()->id)])
            ->latest('last_message_at')
            ->paginate(15)->withQueryString();

        return view('consultations.index', ['consultations' => $consultations, 'role' => 'parent']);
    }

    public function create(Request $request): View
    {
        $children = $request->user()->children()->orderBy('full_name')->get(['id', 'full_name']);
        $assignments = StudentTeacherAssignment::whereIn('student_profile_id', $children->pluck('id'))
            ->where('is_active', true)->with('teacher:id,name')->get();

        return view('parent.consultations.create', [
            'children' => $children,
            'assignments' => $assignments,
            'selectedChild' => $request->integer('child') ?: null,
            'selectedTeacher' => $request->integer('teacher') ?: null,
        ]);
    }

    public function store(ConsultationRequest $request): RedirectResponse
    {
        $consultation = $this->service->open($request->user(), $request->validated());

        return redirect()->route('parent.consultations.show', $consultation)->with('success', 'Konsultasi berhasil diajukan.');
    }

    public function show(Request $request, Consultation $consultation): View
    {
        $this->authorize('view', $consultation);
        $this->service->markRead($consultation, $request->user());
        $consultation->load(['messages.sender:id,name,role_id', 'parent', 'teacher', 'student']);

        return view('consultations.show', ['consultation' => $consultation, 'role' => 'parent']);
    }

    public function reply(ConsultationMessageRequest $request, Consultation $consultation): RedirectResponse
    {
        $this->service->reply($consultation, $request->user(), $request->validated('body'));

        return redirect()->route('parent.consultations.show', $consultation)->with('success', 'Pesan terkirim.');
    }

    /** Orang tua mengusulkan (ulang) waktu konsultasi. */
    public function propose(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->authorize('reply', $consultation);
        $data = $request->validate(['preferred_at' => ['required', 'date', 'after:now']], [], ['preferred_at' => 'usulan jadwal']);

        $consultation->update($data);
        $consultation->load('parent', 'teacher');
        $consultation->teacher->notify(new ConsultationScheduled($consultation, true));

        return back()->with('success', 'Usulan jadwal dikirim ke guru.');
    }

    public function status(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->authorize('updateStatus', $consultation);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'closed'])]]);
        $consultation->update($data);

        return back()->with('success', 'Status konsultasi: '.$consultation->statusLabel().'.');
    }
}
