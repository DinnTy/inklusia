@extends('layouts.app')

@section('title', 'EduProfile Anak')

@section('content')
<x-page-header title="EduProfile Anak" subtitle="Profil, preferensi belajar, dan pengaturan persetujuan data."
    :breadcrumbs="['Dashboard' => route('parent.dashboard'), 'EduProfile' => null]">
    <a href="{{ route('parent.children.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Tambah anak</a>
</x-page-header>

@if ($children->isEmpty())
    <x-empty-state illus="family" title="Belum ada profil anak" message="Buat profil anak untuk mulai terhubung dengan guru.">
        <a href="{{ route('parent.children.create') }}" class="btn btn-primary">Buat profil anak</a>
    </x-empty-state>
@else
    <div class="row g-3">
        @foreach ($children as $child)
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <h2 class="h5">{{ $child->displayName() }}</h2>
                            <span class="badge badge-soft align-self-start">{{ $child->levelLabel() }}</span>
                        </div>
                        <p class="small text-muted mb-2">{{ $child->school?->name ?? 'Sekolah belum diisi' }}{{ $child->age() ? ' • '.$child->age().' tahun' : '' }}</p>
                        <div class="mb-2">
                            @foreach ($child->learningNeeds as $need)
                                <span class="badge text-bg-light border mb-1"><i class="bi {{ $need->icon }} me-1" aria-hidden="true"></i>{{ $need->name }}</span>
                            @endforeach
                        </div>
                        <ul class="list-unstyled small mb-3">
                            <li><i class="bi {{ $child->share_preferences_with_teacher ? 'bi-unlock text-success' : 'bi-lock text-muted' }} me-1" aria-hidden="true"></i>Preferensi {{ $child->share_preferences_with_teacher ? 'dibagikan ke guru' : 'tidak dibagikan' }}</li>
                            <li><i class="bi {{ $child->account ? 'bi-person-check text-success' : 'bi-person-dash text-muted' }} me-1" aria-hidden="true"></i>{{ $child->account ? 'Akun siswa: '.$child->account->email : 'Belum memiliki akun login' }}</li>
                        </ul>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('parent.children.show', $child) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            <a href="{{ route('parent.children.edit', $child) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <a href="{{ route('parent.children.progress', $child) }}" class="btn btn-sm btn-primary">Perkembangan</a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
