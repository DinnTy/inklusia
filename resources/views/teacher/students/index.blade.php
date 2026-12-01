@extends('layouts.app')

@section('title', 'Siswa Saya')

@section('content')
<x-page-header title="Siswa Saya" subtitle="Siswa yang ditugaskan kepada Anda oleh admin."
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Siswa' => null]" />

<form method="GET" class="mb-3 d-flex gap-2" role="search" style="max-width: 480px">
    <label for="q" class="visually-hidden">Cari nama siswa</label>
    <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama siswa">
    <button class="btn btn-outline-primary" type="submit" data-no-spinner="1">Cari</button>
</form>

@if ($students->isEmpty())
    <x-empty-state illus="kids" title="Belum ada siswa" message="Siswa akan muncul setelah admin membuat penugasan." />
@else
    <div class="row g-3">
        @foreach ($students as $s)
            <div class="col-md-6 col-xl-4">
                <div class="card card-hover h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($s->full_name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <h2 class="h6 mb-0"><a href="{{ route('teacher.students.show', $s) }}" class="stretched-link text-reset text-decoration-none">{{ $s->full_name }}</a></h2>
                                <div class="small text-muted">{{ $s->levelLabel() }} {{ $s->grade }}</div>
                            </div>
                        </div>
                        <div class="small text-muted">{{ $s->school?->name ?? 'Sekolah belum diisi' }}</div>
                        <div class="small mt-2"><span class="badge badge-soft">{{ $s->pivot->subject ?? 'Pendamping' }}</span>
                            @unless ($s->share_preferences_with_teacher)
                                <span class="badge text-bg-light border"><i class="bi bi-lock me-1" aria-hidden="true"></i>Preferensi privat</span>
                            @endunless
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="mt-3">{{ $students->links() }}</div>
@endif
@endsection
