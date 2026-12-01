@extends('layouts.app')

@section('title', 'Edit Konten')

@section('content')
<x-page-header :title="'Edit konten: '.$content->label"
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Konten landing' => route('admin.contents.index'), 'Edit' => null]" />

<div class="card" style="max-width: 760px">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.contents.update', $content) }}" novalidate>
            @csrf
            @method('PUT')
            <x-form.input name="title" label="Judul" :value="$content->title" required maxlength="255" />
            <x-form.textarea name="body" label="Isi" :value="$content->body" rows="6" maxlength="5000" help="Teks biasa. HTML tidak akan dirender demi keamanan." />
            <x-form.checkbox name="is_active" label="Tampilkan di landing page" :checked="$content->is_active" />
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a href="{{ route('admin.contents.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
