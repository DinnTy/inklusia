{{--
    Target belajar. Variabel: $student, $goals, $masteryMap, $competencies (opsional), $canCreate (bool)
--}}
<div class="card mb-4" id="target">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0"><i class="bi bi-bullseye me-1" aria-hidden="true"></i>Target belajar</h2>
        @if ($canCreate ?? false)
            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#goal-form-{{ $student->id }}" aria-expanded="false" aria-controls="goal-form-{{ $student->id }}">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah target
            </button>
        @endif
    </div>
    @if ($canCreate ?? false)
        <div class="collapse @if($errors->hasAny(['title', 'target_mastery', 'target_date'])) show @endif border-bottom" id="goal-form-{{ $student->id }}">
            <form method="POST" action="{{ route('goals.store', $student) }}" class="card-body row g-2" novalidate>
                @csrf
                <div class="col-12"><x-form.input name="title" label="Judul target" required placeholder="Contoh: Lancar menjumlahkan sampai 100" maxlength="180" /></div>
                <div class="col-md-6"><x-form.select name="competency_id" label="Kompetensi (opsional)" :options="($competencies ?? collect())->mapWithKeys(fn ($c) => [$c->id => $c->name.' — '.$c->subject])->all()" placeholder="Tanpa kompetensi" help="Bila dipilih, target tercapai otomatis saat penguasaan memenuhi target." /></div>
                <div class="col-6 col-md-3"><x-form.input name="target_mastery" type="number" min="50" max="100" label="Target (%)" value="80" /></div>
                <div class="col-6 col-md-3"><x-form.input name="target_date" type="date" label="Tanggal target" min="{{ now()->toDateString() }}" /></div>
                <div class="col-12"><button type="submit" class="btn btn-primary btn-sm">Simpan target</button></div>
            </form>
        </div>
    @endif
    <ul class="list-group list-group-flush">
        @forelse ($goals as $goal)
            @php $pct = $goal->progressPercent($masteryMap[$goal->competency_id] ?? null); @endphp
            <li class="list-group-item">
                <div class="d-flex justify-content-between gap-2 flex-wrap">
                    <div class="min-w-0">
                        <span class="fw-semibold">@if($goal->status === 'achieved')<i class="bi bi-trophy-fill text-warning me-1" aria-hidden="true"></i>@endif{{ $goal->title }}</span>
                        <div class="small text-muted">
                            {{ $goal->statusLabel() }}
                            @if ($goal->competency) · {{ $goal->competency->name }} (target {{ $goal->target_mastery }}%) @endif
                            @if ($goal->target_date) · sampai {{ $goal->target_date->translatedFormat('d M Y') }} @endif
                            @if ($goal->creator) · dibuat {{ $goal->creator->name }} @endif
                        </div>
                    </div>
                    @can('update', $goal)
                        <div class="d-flex gap-1 align-items-start">
                            @if ($goal->status === 'active')
                                <form method="POST" action="{{ route('goals.update', $goal) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="achieved"><button class="btn btn-sm btn-outline-success" data-no-spinner="1">Tandai tercapai<span class="visually-hidden">: {{ $goal->title }}</span></button></form>
                                <form method="POST" action="{{ route('goals.update', $goal) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="archived"><button class="btn btn-sm btn-outline-secondary" data-no-spinner="1">Arsipkan<span class="visually-hidden">: {{ $goal->title }}</span></button></form>
                            @else
                                <form method="POST" action="{{ route('goals.update', $goal) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="active"><button class="btn btn-sm btn-outline-primary" data-no-spinner="1">Aktifkan lagi<span class="visually-hidden">: {{ $goal->title }}</span></button></form>
                            @endif
                            <x-delete-button :action="route('goals.destroy', $goal)" :confirm="'Hapus target '.$goal->title.'?'" />
                        </div>
                    @endcan
                </div>
                @if ($pct !== null)
                    <div class="progress mt-2" style="height:10px" role="progressbar" aria-label="Kemajuan menuju target {{ $goal->title }}" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: {{ $pct }}%"></div></div>
                @endif
            </li>
        @empty
            <li class="list-group-item text-muted small">Belum ada target belajar.</li>
        @endforelse
    </ul>
</div>
