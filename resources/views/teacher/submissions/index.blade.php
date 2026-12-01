@extends('layouts.app')

@section('title', 'Pengumpulan Tugas')

@section('content')
<x-page-header title="Pengumpulan Tugas" :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Pengumpulan' => null]" />

<ul class="nav nav-pills mb-3" aria-label="Filter status">
    @foreach (['' => 'Semua'] + \App\Models\LearningSubmission::STATUSES as $key => $label)
        <li class="nav-item"><a class="nav-link @if(request('status', '') === $key) active @endif" href="{{ route('teacher.submissions.index', $key ? ['status' => $key] : []) }}">{{ $label }}</a></li>
    @endforeach
</ul>

<div class="card">
    @if ($submissions->isEmpty())
        <x-empty-state icon="bi-inbox" title="Belum ada pengumpulan" />
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <caption class="visually-hidden">Pengumpulan tugas</caption>
                <thead class="table-light"><tr><th scope="col">Siswa</th><th scope="col">Aktivitas</th><th scope="col">Dikirim</th><th scope="col">Status</th><th scope="col">Skor</th><th scope="col"></th></tr></thead>
                <tbody>
                    @foreach ($submissions as $sub)
                        <tr>
                            <td>{{ $sub->student->full_name }}</td>
                            <td>{{ $sub->activity->title }}</td>
                            <td class="small">{{ $sub->submitted_at->translatedFormat('d M Y H:i') }}</td>
                            <td><x-status-badge :status="$sub->status" :label="$sub->statusLabel()" /></td>
                            <td>{{ $sub->score !== null ? $sub->score.'/'.$sub->activity->max_score : '—' }}</td>
                            <td class="text-end"><a href="{{ route('teacher.submissions.edit', $sub) }}" class="btn btn-sm btn-primary">Tinjau</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<div class="mt-3">{{ $submissions->links() }}</div>
@endsection
