<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Models\LearningNeed;
use App\Models\Role;
use App\Models\SiteContent;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        // Statistik aktual dari database (tidak ada angka hardcode).
        $stats = [
            'quizzes' => \App\Models\Quiz::where('is_published', true)->count(),
            'materials' => LearningMaterial::where('is_published', true)->count(),
            'teachers' => User::withRole(Role::TEACHER)->where('status', 'active')->count(),
            'students' => StudentProfile::count(),
        ];

        return view('home', [
            'stats' => $stats,
            'contents' => SiteContent::activeByKey(),
            // Materi publik terbaru untuk karusel beranda.
            'materials' => LearningMaterial::query()
                ->where('visibility', 'public')->where('is_published', true)
                ->with(['category', 'formats', 'learningNeeds'])
                ->latest('published_at')->take(8)->get(),
            // Kelompok kebutuhan belajar beserta jumlah materi publiknya.
            'needs' => LearningNeed::query()
                ->withCount(['materials' => fn ($q) => $q->where('visibility', 'public')->where('is_published', true)])
                ->orderBy('name')->get(),
        ]);
    }
}
