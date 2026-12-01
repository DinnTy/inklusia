@extends('layouts.app')

@section('title', 'Ajukan Konsultasi')

@section('content')
@php
    $map = $assignments->groupBy('student_profile_id')->map(fn ($items) => $items->map(fn ($a) => ['id' => $a->teacher_id, 'name' => $a->teacher->name, 'subject' => $a->subject])->values());
@endphp
<x-page-header title="Ajukan konsultasi" subtitle="Konsultasi hanya dapat diajukan kepada guru yang ditugaskan untuk anak Anda."
    :breadcrumbs="['Dashboard' => route('parent.dashboard'), 'Konsultasi' => route('parent.consultations.index'), 'Ajukan' => null]" />

@if ($children->isEmpty())
    <x-empty-state icon="bi-person-hearts" title="Belum ada profil anak" message="Buat profil anak terlebih dahulu.">
        <a href="{{ route('parent.children.create') }}" class="btn btn-primary">Buat profil anak</a>
    </x-empty-state>
@elseif ($assignments->isEmpty())
    <x-empty-state icon="bi-person-video3" title="Belum ada guru yang ditugaskan" message="Konsultasi dapat diajukan setelah admin menugaskan guru untuk anak Anda." />
@else
    <div class="card" style="max-width: 820px">
        <div class="card-body">
            <form method="POST" action="{{ route('parent.consultations.store') }}" novalidate>
                @csrf
                <div class="row">
                    <div class="col-md-6">
                        <x-form.select name="student_profile_id" label="Anak" required :options="$children->pluck('full_name', 'id')->all()" :value="$selectedChild" data-child-select />
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="teacher_id" class="form-label fw-semibold">Guru <span class="text-danger" aria-hidden="true">*</span></label>
                            <select name="teacher_id" id="teacher_id" class="form-select @error('teacher_id') is-invalid @enderror" required
                                    data-teacher-select data-assignments="{{ json_encode($map) }}" data-selected="{{ old('teacher_id', $selectedTeacher) }}">
                                @foreach ($assignments->unique('teacher_id') as $a)
                                    <option value="{{ $a->teacher_id }}" @selected((string) old('teacher_id', $selectedTeacher) === (string) $a->teacher_id)>{{ $a->teacher->name }}</option>
                                @endforeach
                            </select>
                            @error('teacher_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
                <x-form.input name="subject" label="Topik konsultasi" required maxlength="180" placeholder="Contoh: Strategi belajar membaca di rumah" />
                <x-form.textarea name="message" label="Pesan" required rows="5" maxlength="5000" />
                <x-form.input name="preferred_at" type="datetime-local" label="Jadwal yang diinginkan (opsional)" min="{{ now()->format('Y-m-d\TH:i') }}" />
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1" aria-hidden="true"></i>Ajukan konsultasi</button>
                    <a href="{{ route('parent.consultations.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
