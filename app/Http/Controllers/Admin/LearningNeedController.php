<?php

namespace App\Http\Controllers\Admin;

use App\Models\LearningNeed;

class LearningNeedController extends MasterDataController
{
    protected function model(): string
    {
        return LearningNeed::class;
    }

    protected function routePrefix(): string
    {
        return 'admin.learning-needs';
    }

    protected function title(): string
    {
        return 'Kebutuhan Dukungan Belajar';
    }

    protected function description(): string
    {
        return 'Gunakan istilah dukungan pembelajaran, bukan label diagnosis medis.';
    }

    protected function usageRelation(): string
    {
        return 'students';
    }

    protected function usageLabel(): string
    {
        return 'Jumlah siswa';
    }
}
