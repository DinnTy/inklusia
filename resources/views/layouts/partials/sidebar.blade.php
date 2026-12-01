@php
    $user = auth()->user();
    $menus = match (true) {
        $user->isAdmin() => [
            'Utama' => [
                ['admin.dashboard', 'bi-speedometer2', 'Dashboard', 'admin.dashboard'],
            ],
            'Pengguna' => [
                ['admin.users.index', 'bi-people', 'Manajemen pengguna', 'admin.users.*'],
                ['admin.assignments.index', 'bi-diagram-3', 'Penugasan guru–siswa', 'admin.assignments.*'],
                ['admin.schools.index', 'bi-building', 'Daftar sekolah', 'admin.schools.*'],
            ],
            'Pembelajaran' => [
                ['admin.materials.index', 'bi-journal-richtext', 'Materi publik', 'admin.materials.*'],
                ['quizzes.index', 'bi-patch-question', 'Latihan publik', 'quizzes.*'],
                ['competencies.index', 'bi-bar-chart-steps', 'Kompetensi', 'competencies.*'],
                ['admin.categories.index', 'bi-tags', 'Kategori', 'admin.categories.*'],
                ['admin.learning-needs.index', 'bi-hand-thumbs-up', 'Kebutuhan dukungan', 'admin.learning-needs.*'],
                ['learning.index', 'bi-collection', 'Perpustakaan materi', 'learning.*'],
            ],
            'Sistem' => [
                ['admin.contents.index', 'bi-window-stack', 'Konten landing page', 'admin.contents.*'],
                ['admin.logs.index', 'bi-clipboard-data', 'Laporan aktivitas', 'admin.logs.*'],
            ],
        ],
        $user->isTeacher() => [
            'Utama' => [
                ['teacher.dashboard', 'bi-speedometer2', 'Dashboard', 'teacher.dashboard'],
                ['teacher.students.index', 'bi-people', 'Siswa saya', 'teacher.students.*|teacher.notes.*'],
                ['teacher.insight', 'bi-clipboard2-pulse', 'Analisis kompetensi', 'teacher.insight'],
            ],
            'Smart Learning' => [
                ['teacher.materials.index', 'bi-journal-richtext', 'Materi saya', 'teacher.materials.*'],
                ['quizzes.index', 'bi-patch-question', 'Latihan interaktif', 'quizzes.*'],
                ['competencies.index', 'bi-bar-chart-steps', 'Kompetensi', 'competencies.*'],
                ['teacher.activities.index', 'bi-clipboard-check', 'Tugas', 'teacher.activities.*'],
                ['teacher.submissions.index', 'bi-inbox', 'Pengumpulan tugas', 'teacher.submissions.*'],
                ['learning.index', 'bi-collection', 'Perpustakaan materi', 'learning.*'],
            ],
            'Teacher Connect' => [
                ['teacher.consultations.index', 'bi-chat-dots', 'Konsultasi', 'teacher.consultations.index|teacher.consultations.show', $openConsultations],
                ['teacher.consultations.agenda', 'bi-calendar-week', 'Jadwal konsultasi', 'teacher.consultations.agenda'],
            ],
        ],
        $user->isParent() => [
            'Utama' => [
                ['parent.dashboard', 'bi-speedometer2', 'Dashboard', 'parent.dashboard'],
                ['parent.children.index', 'bi-person-hearts', 'EduProfile & perkembangan', 'parent.children.*'],
                ['parent.teachers.index', 'bi-person-video3', 'Guru anak', 'parent.teachers.*'],
            ],
            'Belajar' => [
                ['learning.index', 'bi-collection', 'Materi pembelajaran', 'learning.*'],
            ],
            'Parent Connect' => [
                ['parent.consultations.index', 'bi-chat-dots', 'Konsultasi guru', 'parent.consultations.*', $openConsultations],
            ],
        ],
        default => [
            'Belajar' => [
                ['student.dashboard', 'bi-house-heart', 'Beranda', 'student.dashboard'],
                ['student.recommendations.index', 'bi-stars', 'Untukku', 'student.recommendations.*'],
                ['student.path', 'bi-signpost-split', 'Jalur belajarku', 'student.path'],
                ['learning.index', 'bi-collection-play', 'Materi', 'learning.*'],
                ['student.practice.index', 'bi-controller', 'Latihan', 'student.practice.*|student.attempts.*'],
                ['student.assistant', 'bi-chat-heart', 'Tanya Inko', 'student.assistant*'],
                ['student.activities.index', 'bi-clipboard-check', 'Tugas', 'student.activities.*'],
            ],
            'Perkembanganku' => [
                ['student.today', 'bi-journal-check', 'Ringkasan hari ini', 'student.today'],
                ['student.progress', 'bi-graph-up-arrow', 'Perkembangan', 'student.progress'],
                ['student.goals', 'bi-bullseye', 'Targetku', 'student.goals'],
                ['student.achievements', 'bi-award', 'Pencapaian', 'student.achievements'],
                ['student.history', 'bi-clock-history', 'Riwayat', 'student.history'],
                ['student.learning-style.edit', 'bi-sliders', 'Gaya belajarku', 'student.learning-style.*'],
            ],
        ],
    };
@endphp

<aside class="app-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-label="Menu samping">
    <div class="offcanvas-header">
        <span class="brand-name">INKLUSIA</span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Tutup menu"></button>
    </div>
    <div class="sidebar-panel d-flex flex-column w-100">
        <a href="{{ route('dashboard') }}" class="d-none d-lg-flex align-items-center gap-2 text-decoration-none mb-1 px-2">
            <span class="brand-mark" aria-hidden="true">IN</span>
            <span>
                <span class="brand-name">INKLUSIA</span>
                <span class="brand-tag">Education Without Barriers</span>
            </span>
        </a>
        <nav aria-label="Menu {{ $user->role->name }}">
            @php $toneList = \App\Support\Illustration::TONES; $toneIndex = 0; @endphp
            @foreach ($menus as $heading => $items)
                <div class="nav-heading">{{ $heading }}</div>
                <ul class="nav flex-column gap-1">
                    @foreach ($items as $item)
                        @php
                            $active = collect(explode('|', $item[3]))->contains(fn ($p) => request()->routeIs($p));
                            $tone = $toneList[$toneIndex++ % count($toneList)];
                        @endphp
                        <li class="nav-item">
                            <a href="{{ route($item[0]) }}" class="nav-link tone-{{ $tone }} @if($active) active @endif" @if($active) aria-current="page" @endif>
                                <span class="nav-ico" aria-hidden="true"><i class="bi {{ $item[1] }}"></i></span>
                                <span class="flex-grow-1">{{ $item[2] }}</span>
                                @if (! empty($item[4]))
                                    <span class="badge bg-danger">{{ $item[4] }}<span class="visually-hidden"> aktif</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </nav>
        <div class="sidebar-mascot mt-auto d-none d-lg-block">
            <x-illus name="mascot" class="ik-float" />
            <p class="small fw-bold mb-2">Butuh tampilan lebih nyaman?</p>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="offcanvas" data-bs-target="#a11yPanel" aria-controls="a11yPanel">
                <i class="bi bi-universal-access me-1" aria-hidden="true"></i>Aksesibilitas
            </button>
        </div>
    </div>
</aside>
