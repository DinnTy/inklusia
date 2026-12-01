<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialRequest;
use App\Http\Resources\MaterialResource;
use App\Models\LearningMaterial;
use App\Services\MaterialService;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MaterialController extends Controller
{
    public function __construct(private MaterialService $service) {}

    /** GET /api/materials — materi yang boleh diakses pengguna. Filter: q, subject, level, category, format. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $materials = LearningMaterial::visibleTo($request->user())
            ->filter($request->only(['q', 'subject', 'level', 'category', 'format', 'need']))
            ->with(['category', 'author:id,name', 'formats', 'learningNeeds'])
            ->latest('published_at')
            ->paginate(min($request->integer('per_page', 15), 100))->withQueryString();

        return MaterialResource::collection($materials);
    }

    public function show(Request $request, LearningMaterial $material): MaterialResource
    {
        $this->authorize('view', $material);

        return new MaterialResource($material->load(['category', 'author:id,name', 'formats', 'students', 'learningNeeds']));
    }

    /** POST /api/materials — guru/admin. Mendukung multipart (file) maupun JSON (teks/tautan video). */
    public function store(MaterialRequest $request): JsonResponse
    {
        $this->authorize('create', LearningMaterial::class);
        $material = $this->service->save($request->validated(), $request->user());
        ActivityLogger::log('material.created', "API: membuat materi {$material->title}", $material);

        return (new MaterialResource($material->load('category', 'author:id,name', 'formats', 'learningNeeds')))
            ->additional(['message' => 'Materi berhasil dibuat.'])
            ->response()->setStatusCode(201);
    }

    public function update(MaterialRequest $request, LearningMaterial $material): MaterialResource
    {
        $this->authorize('update', $material);
        $material = $this->service->save($request->validated(), $request->user(), $material);

        return (new MaterialResource($material->load('category', 'author:id,name', 'formats', 'learningNeeds')))
            ->additional(['message' => 'Materi diperbarui.']);
    }

    public function destroy(LearningMaterial $material): JsonResponse
    {
        $this->authorize('delete', $material);
        $this->service->delete($material);

        return response()->json(['message' => 'Materi dihapus.']);
    }
}
