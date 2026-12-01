<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConsultationMessageRequest;
use App\Http\Requests\ConsultationScheduleRequest;
use App\Models\Consultation;
use App\Notifications\ConsultationScheduled;
use App\Services\ConsultationService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $service) {}

    public function index(Request $request): View
    {
        $consultations = Consultation::where('teacher_id', $request->user()->id)
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->with(['parent:id,name', 'student:id,full_name', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '!=', $request->user()->id)])
            ->latest('last_message_at')
            ->paginate(15)->withQueryString();

        return view('consultations.index', ['consultations' => $consultations, 'role' => 'teacher']);
    }

    public function show(Request $request, Consultation $consultation): View
    {
        $this->authorize('view', $consultation);
        $this->service->markRead($consultation, $request->user());
        $consultation->load(['messages.sender:id,name,role_id', 'parent', 'teacher', 'student']);

        return view('consultations.show', ['consultation' => $consultation, 'role' => 'teacher']);
    }

    public function reply(ConsultationMessageRequest $request, Consultation $consultation): RedirectResponse
    {
        $this->service->reply($consultation, $request->user(), $request->validated('body'));

        return redirect()->route('teacher.consultations.show', $consultation)->with('success', 'Pesan terkirim.');
    }

    /** Pengelolaan jadwal: guru menetapkan / mengubah jadwal konsultasi. */
    public function schedule(ConsultationScheduleRequest $request, Consultation $consultation): RedirectResponse
    {
        $consultation->update($request->validated() + [
            'status' => $consultation->status === 'pending' ? 'active' : $consultation->status,
        ]);

        $consultation->load('parent', 'teacher');
        $consultation->parent->notify(new ConsultationScheduled($consultation));
        ActivityLogger::log('consultation.scheduled', 'Guru menetapkan jadwal konsultasi', $consultation);

        return back()->with('success', 'Jadwal konsultasi disimpan dan dikirim ke orang tua.');
    }

    /** Daftar jadwal konsultasi mendatang milik guru. */
    public function agenda(Request $request): View
    {
        $upcoming = Consultation::where('teacher_id', $request->user()->id)
            ->whereNotNull('scheduled_at')->where('scheduled_at', '>=', now()->startOfDay())
            ->where('status', '!=', 'closed')
            ->with(['parent:id,name', 'student:id,full_name'])
            ->orderBy('scheduled_at')->get();

        $requests = Consultation::where('teacher_id', $request->user()->id)
            ->whereNull('scheduled_at')->where('status', '!=', 'closed')
            ->with(['parent:id,name', 'student:id,full_name'])
            ->orderByRaw('preferred_at IS NULL, preferred_at asc')->get();

        return view('teacher.consultations.agenda', compact('upcoming', 'requests'));
    }

    public function status(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->authorize('updateStatus', $consultation);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Consultation::STATUSES))]]);
        $consultation->update($data);

        return back()->with('success', 'Status konsultasi: '.$consultation->statusLabel().'.');
    }
}
