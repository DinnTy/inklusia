<?php

namespace App\Http\Controllers;

use App\Models\Competency;
use App\Support\ActivityLogger;
use App\Support\EducationLevel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kompetensi pembelajaran (guru & admin). Guru mengubah kompetensi buatannya sendiri; admin semua.
 */
class CompetencyController extends Controller
{
    public function index(Request $request): View
    {
        $competencies = Competency::query()
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('code', 'like', "%{$t}%")))
            ->when($request->query('subject'), fn ($q, $v) => $q->where('subject', $v))
            ->withCount(['materials', 'quizzes', 'masteries'])
            ->with('creator:id,name')
            ->orderBy('subject')->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('competencies.index', [
            'competencies' => $competencies,
            'subjects' => Competency::distinct()->orderBy('subject')->pluck('subject'),
            'editing' => $request->query('edit') ? Competency::find($request->query('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $competency = Competency::create($this->validated($request) + ['created_by' => $request->user()->id]);
        ActivityLogger::log('competency.created', "Menambahkan kompetensi {$competency->name}", $competency);

        return redirect()->route('competencies.index')->with('success', 'Kompetensi ditambahkan.');
    }

    public function update(Request $request, Competency $competency): RedirectResponse
    {
        $this->authorizeOwner($request, $competency);
        $competency->update($this->validated($request, $competency));

        return redirect()->route('competencies.index')->with('success', 'Kompetensi diperbarui.');
    }

    public function destroy(Request $request, Competency $competency): RedirectResponse
    {
        $this->authorizeOwner($request, $competency);
        $competency->delete();

        return redirect()->route('competencies.index')->with('success', 'Kompetensi dihapus. Riwayat penguasaan untuk kompetensi ini ikut terhapus.');
    }

    private function authorizeOwner(Request $request, Competency $competency): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $competency->created_by === $user->id, 403, 'Anda hanya dapat mengubah kompetensi yang Anda buat.');
    }

    private function validated(Request $request, ?Competency $competency = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:40', Rule::unique('competencies', 'code')->ignore($competency?->id)],
            'name' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:100'],
            'education_level' => ['required', Rule::in(EducationLevel::materialKeys())],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [], ['code' => 'kode', 'name' => 'nama kompetensi', 'subject' => 'mata pelajaran', 'education_level' => 'jenjang']);
    }
}
