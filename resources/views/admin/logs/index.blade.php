@extends('layouts.app')

@section('title', 'Laporan Aktivitas Sistem')

@section('content')
<x-page-header title="Laporan Aktivitas Sistem" subtitle="Catatan aktivitas penting (audit trail). Isi percakapan konsultasi tidak dicatat."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Laporan aktivitas' => null]" />

<div class="row g-4">
    <div class="col-lg-9">
        <form method="GET" class="card mb-3" role="search" aria-label="Filter log">
            <div class="card-body row g-2 align-items-end">
                <div class="col-md-3"><label for="action" class="form-label small fw-semibold">Modul</label>
                    <select id="action" name="action" class="form-select"><option value="">Semua</option>
                        @foreach ($actionGroups as $g)<option value="{{ $g }}" @selected(($filters['action'] ?? '') === $g)>{{ $g }}</option>@endforeach
                    </select></div>
                <div class="col-md-3"><label for="q" class="form-label small fw-semibold">Kata kunci</label><input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control"></div>
                <div class="col-6 col-md-2"><label for="from" class="form-label small fw-semibold">Dari</label><input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control"></div>
                <div class="col-6 col-md-2"><label for="to" class="form-label small fw-semibold">Sampai</label><input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control"></div>
                <div class="col-md-2 d-grid"><button type="submit" class="btn btn-primary" data-no-spinner="1">Filter</button></div>
            </div>
        </form>
        <div class="card">
            @if ($logs->isEmpty())
                <x-empty-state icon="bi-clipboard-data" title="Tidak ada log" />
            @else
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <caption class="visually-hidden">Log aktivitas</caption>
                        <thead class="table-light"><tr><th scope="col">Waktu</th><th scope="col">Pengguna</th><th scope="col">Aksi</th><th scope="col">Keterangan</th><th scope="col">IP</th></tr></thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="small text-nowrap">{{ $log->created_at?->translatedFormat('d M Y H:i') }}</td>
                                    <td class="small">{{ $log->user?->name ?? 'Sistem / akun terhapus' }}</td>
                                    <td><span class="badge badge-soft">{{ $log->action }}</span></td>
                                    <td class="small">{{ $log->description }}</td>
                                    <td class="small text-muted">{{ $log->ip_address }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="mt-3">{{ $logs->links() }}</div>
    </div>
    <div class="col-lg-3">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Aksi terbanyak</h2></div>
            <ul class="list-group list-group-flush">
                @forelse ($summary as $action => $total)
                    <li class="list-group-item d-flex justify-content-between small"><span>{{ $action }}</span><strong>{{ $total }}</strong></li>
                @empty
                    <li class="list-group-item small text-muted">Belum ada data.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
