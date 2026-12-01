<?php

namespace App\Http\Controllers\Admin;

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

/**
 * Admin mengelola materi publik. Materi khusus siswa hanya terlihat sebagai metadata.
 */
class MaterialController extends Controller
{
    public function __construct(private MaterialService $service) {}

    public function index(Request $request): View
    {
        $materials = LearningMaterial::query()
            ->filter($request->only(['q', 'category', 'level']))
            ->when($request->query('visibility'), fn ($q, $v) => $q->where('visibility', $v))
            ->with(['author:id,name', 'category', 'formats'])
            ->withCount('students')
            ->latest()
            ->paginate(15)->withQueryString();

        return view('admin.materials.index', [
            'materials' => $materials,
            'categories' => LearningCategory::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.materials.form', [
            'material' => new LearningMaterial(['visibility' => 'public', 'education_level' => 'umum', 'is_published' => true]),
            'categories' => LearningCategory::orderBy('name')->get(),
            'needs' => LearningNeed::orderBy('name')->get(),
        ]);
    }

    public function store(MaterialRequest $request): RedirectResponse
    {
        $this->authorize('create', LearningMaterial::class);
        $material = $this->service->save($request->validated(), $request->user());
        ActivityLogger::log('material.created', "Admin membuat materi publik {$material->title}", $material);

        return redirect()->route('admin.materials.index')->with('success', 'Materi publik berhasil dibuat.');
    }

    public function edit(LearningMaterial $material): View
    {
        $this->authorize('update', $material);
        $material->load('formats', 'learningNeeds');

        return view('admin.materials.form', [
            'material' => $material,
            'categories' => LearningCategory::orderBy('name')->get(),
            'needs' => LearningNeed::orderBy('name')->get(),
        ]);
    }

    public function update(MaterialRequest $request, LearningMaterial $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $this->service->save($request->validated(), $request->user(), $material);
        ActivityLogger::log('material.updated', "Admin memperbarui materi {$material->title}", $material);

        return redirect()->route('admin.materials.index')->with('success', 'Materi diperbarui.');
    }

    public function togglePublish(LearningMaterial $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $material->update(['is_published' => ! $material->is_published]);

        return back()->with('success', $material->is_published ? 'Materi dipublikasikan.' : 'Materi disembunyikan.');
    }

    public function destroy(LearningMaterial $material): RedirectResponse
    {
        $this->authorize('delete', $material);
        $title = $material->title;
        $this->service->delete($material);
        ActivityLogger::log('material.deleted', "Admin menghapus materi {$title}");

        return redirect()->route('admin.materials.index')->with('success', 'Materi dihapus.');
    }
}
