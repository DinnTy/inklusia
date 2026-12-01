<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LearningCategory;
use App\Models\LearningFormat;
use App\Support\EducationLevel;
use Illuminate\Http\JsonResponse;

/**
 * Data referensi publik untuk filter materi.
 */
class ReferenceController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'education_levels' => EducationLevel::SCHOOL,
                'categories' => LearningCategory::orderBy('name')->get(['id', 'name', 'icon']),
                'formats' => LearningFormat::all(['id', 'code', 'name']),
            ],
        ]);
    }
}
