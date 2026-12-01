@extends('layouts.app')

@section('title', $title)

@section('content')
<x-page-header :title="$title" :subtitle="$description ?: null"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), $title => null]" />

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">{{ $editing ? 'Edit data' : 'Tambah data' }}</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ $editing ? route($routePrefix.'.update', $editing->id) : route($routePrefix.'.store') }}" novalidate>
                    @csrf
                    @if ($editing) @method('PUT') @endif
                    <x-form.input name="name" label="Nama" :value="$editing?->name" required maxlength="100" />
                    <x-form.input name="icon" label="Ikon (Bootstrap Icons)" :value="$editing?->icon" placeholder="bi-check-circle"
                        help="Opsional. Lihat daftar di icons.getbootstrap.com" />
                    <x-form.textarea name="description" label="Deskripsi" :value="$editing?->description" rows="3" maxlength="255" />
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ $editing ? 'Simpan perubahan' : 'Tambah' }}</button>
                        @if ($editing)
                            <a href="{{ route($routePrefix.'.index') }}" class="btn btn-outline-secondary">Batal</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            @if ($items->isEmpty())
                <x-empty-state icon="bi-list-ul" title="Belum ada data" />
            @else
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <caption class="visually-hidden">{{ $title }}</caption>
                        <thead class="table-light"><tr><th scope="col">Nama</th><th scope="col">{{ $usageLabel }}</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr @if($editing?->id === $item->id) class="table-warning" @endif>
                                    <td>
                                        <i class="bi {{ $item->icon ?? 'bi-dot' }} me-1 text-primary" aria-hidden="true"></i><span class="fw-semibold">{{ $item->name }}</span>
                                        @if ($item->description)<div class="small text-muted">{{ $item->description }}</div>@endif
                                    </td>
                                    <td>{{ $item->{$usageKey} ?? 0 }}</td>
                                    <td class="text-end text-nowrap">
                                        <a href="{{ route($routePrefix.'.edit', $item->id) }}" class="btn btn-sm btn-outline-primary">Edit<span class="visually-hidden"> {{ $item->name }}</span></a>
                                        <x-delete-button :action="route($routePrefix.'.destroy', $item->id)" :confirm="'Hapus '.$item->name.'? Data ini akan dilepas dari seluruh relasi.'" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="mt-3">{{ $items->links() }}</div>
    </div>
</div>
@endsection
