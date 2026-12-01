<?php

namespace App\Http\Controllers\Admin;

use App\Models\LearningCategory;

class LearningCategoryController extends MasterDataController
{
    protected function model(): string
    {
        return LearningCategory::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.categories';
    }

    protected function title(): string
    {
        return 'Kategori Pembelajaran';
    }

    protected function usageRelation(): string
    {
        return 'materials';
    }

    protected function usageLabel(): string
    {
        return 'Jumlah materi';
    }
}
