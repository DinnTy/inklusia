@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<x-page-header title="Notifikasi" :breadcrumbs="['Dashboard' => route('dashboard'), 'Notifikasi' => null]">
    @if (auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline-primary"><i class="bi bi-check2-all me-1" aria-hidden="true"></i>Tandai semua dibaca</button>
        </form>
    @endif
</x-page-header>

@if ($notifications->isEmpty())
    <x-empty-state illus="mascot" title="Belum ada notifikasi" message="Notifikasi pesan konsultasi, aktivitas baru, dan hasil tinjauan tugas akan muncul di sini." />
@else
    <div class="list-group">
        @foreach ($notifications as $n)
            <a href="{{ route('notifications.open', $n->id) }}" class="list-group-item list-group-item-action d-flex gap-3 py-3 {{ $n->read_at ? '' : 'bg-light' }}">
                <i class="bi {{ $n->data['icon'] ?? 'bi-bell' }} fs-4 text-primary" aria-hidden="true"></i>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex justify-content-between gap-2">
                        <span class="fw-semibold">{{ $n->data['title'] ?? 'Notifikasi' }}</span>
                        <small class="text-muted text-nowrap">{{ $n->created_at->diffForHumans() }}</small>
                    </div>
                    <div class="small text-muted text-truncate">{{ $n->data['message'] ?? '' }}</div>
                </div>
                @unless ($n->read_at)
                    <span class="badge bg-danger align-self-center">Baru</span>
                @endunless
            </a>
        @endforeach
    </div>
    <div class="mt-3">{{ $notifications->links() }}</div>
@endif
@endsection
