<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\LearningActivity;
use App\Models\LearningMaterial;
use App\Models\LearningSubmission;
use App\Models\MaterialAccessLog;
use App\Models\Role;
use App\Models\School;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $usersByRole = Role::withCount('users')->get()->pluck('users_count', 'name');

        $stats = [
            'users' => User::count(),
            'pending_users' => User::where('status', 'pending')->count(),
            'students' => StudentProfile::count(),
            'schools' => School::count(),
            'materials' => LearningMaterial::count(),
            'materials_published' => LearningMaterial::where('is_published', true)->count(),
            'activities' => LearningActivity::count(),
            'submissions' => LearningSubmission::count(),
            'consultations' => Consultation::count(),
            'material_access' => MaterialAccessLog::count(),
            'quizzes' => \App\Models\Quiz::count(),
            'attempts' => \App\Models\QuizAttempt::whereNotNull('finished_at')->count(),
            'competencies' => \App\Models\Competency::count(),
        ];

        // Grafik aktivitas 30 hari terakhir (data agregat — tanpa membuka isi percakapan).
        $start = Carbon::today()->subDays(29);
        $labels = collect(range(0, 29))->map(fn ($i) => $start->copy()->addDays($i));
        $series = [
            'Akses materi' => $this->daily(MaterialAccessLog::query(), 'accessed_at', $start),
            'Pengumpulan tugas' => $this->daily(LearningSubmission::query(), 'submitted_at', $start),
            'Pesan konsultasi' => $this->daily(ConsultationMessage::query(), 'created_at', $start),
            'Pendaftaran akun' => $this->daily(User::query(), 'created_at', $start),
        ];

        $chart = [
            'labels' => $labels->map(fn (Carbon $d) => $d->translatedFormat('d M'))->all(),
            'datasets' => collect($series)->map(fn ($counts, $label) => [
                'label' => $label,
                'data' => $labels->map(fn (Carbon $d) => (int) ($counts[$d->toDateString()] ?? 0))->all(),
            ])->values()->all(),
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'usersByRole' => $usersByRole,
            'chart' => $chart,
            'schoolsByLevel' => School::selectRaw('education_level, count(*) as total')->groupBy('education_level')->pluck('total', 'education_level'),
            'recentLogs' => ActivityLog::with('user:id,name')->latest('created_at')->take(8)->get(),
        ]);
    }

    /** @return array<string,int> tanggal => jumlah */
    private function daily($query, string $column, Carbon $start): array
    {
        return $query->where($column, '>=', $start)
            ->selectRaw("DATE({$column}) as day, COUNT(*) as total")
            ->groupBy('day')
            ->pluck('total', 'day')
            ->all();
    }
}
