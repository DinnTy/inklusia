<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialRequest;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\LearningNeed;
use App\Services\MaterialService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function __construct(private MaterialService $service) {}

    public function index(Request $request): View
    {
        $materials = $request->user()->materials()
            ->filter($request->only(['q', 'category', 'level']))
            ->with(['category', 'formats', 'learningNeeds'])
            ->withCount(['students', 'accessLogs'])
            ->latest()
            ->paginate(12)->withQueryString();

        return view('teacher.materials.index', [
            'materials' => $materials,
            'categories' => LearningCategory::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('teacher.materials.form', $this->formData($request, new LearningMaterial([
            'visibility' => 'assigned', 'education_level' => 'sd', 'is_published' => true,
        ])));
    }

    public function store(MaterialRequest $request): RedirectResponse
    {
        $this->authorize('create', LearningMaterial::class);
        $material = $this->service->save($request->validated(), $request->user());
        ActivityLogger::log('material.created', "Guru membuat materi {$material->title}", $material);

        return redirect()->route('learning.show', $material)->with('success', 'Materi berhasil dibuat.');
    }

    public function edit(Request $request, LearningMaterial $material): View
    {
        $this->authorize('update', $material);
        $material->load('formats', 'students', 'learningNeeds');

        return view('teacher.materials.form', $this->formData($request, $material));
    }

    public function update(MaterialRequest $request, LearningMaterial $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $this->service->save($request->validated(), $request->user(), $material);
        ActivityLogger::log('material.updated', "Guru memperbarui materi {$material->title}", $material);

        return redirect()->route('learning.show', $material)->with('success', 'Materi berhasil diperbarui.');
    }

    public function destroy(LearningMaterial $material): RedirectResponse
    {
        $this->authorize('delete', $material);
        $title = $material->title;
        $this->service->delete($material);
        ActivityLogger::log('material.deleted', "Guru menghapus materi {$title}");

        return redirect()->route('teacher.materials.index')->with('success', 'Materi dihapus.');
    }

    private function formData(Request $request, LearningMaterial $material): array
    {
        return [
            'material' => $material,
            'categories' => LearningCategory::orderBy('name')->get(),
            'needs' => LearningNeed::orderBy('name')->get(),
            'students' => $request->user()->assignedStudents()->with('preferredFormat')->orderBy('full_name')->get(),
        ];
    }
}
