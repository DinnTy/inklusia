@extends('layouts.app')

@section('title', 'Catatan Perkembangan')

@section('content')
<x-page-header :title="($note->exists ? 'Edit' : 'Tambah').' catatan perkembangan'" :subtitle="$student->full_name"
    :breadcrumbs="['Dashboard' => route('teacher.dashboard'), 'Siswa' => route('teacher.students.index'), $student->full_name => route('teacher.students.show', $student), 'Catatan' => null]" />

<div class="card" style="max-width: 820px">
    <div class="card-body">
        <form method="POST" action="{{ $note->exists ? route('teacher.notes.update', [$student, $note]) : route('teacher.notes.store', $student) }}" novalidate>
            @csrf
            @if ($note->exists) @method('PUT') @endif
            <div class="row">
                <div class="col-md-6"><x-form.input name="subject" label="Mata pelajaran / aspek" :value="$note->subject" required /></div>
                <div class="col-md-6"><x-form.input name="observed_on" type="date" label="Tanggal pengamatan" :value="$note->observed_on?->toDateString()" required max="{{ now()->toDateString() }}" /></div>
            </div>
            <x-form.input name="title" label="Judul catatan" :value="$note->title" required placeholder="Contoh: Mampu membaca kalimat sederhana" />
            <x-form.textarea name="note" label="Catatan perkembangan" :value="$note->note" rows="5" required
                help="Fokus pada kemajuan dan strategi yang membantu. Hindari label atau istilah diagnosis." />
            <x-form.select name="achievement_level" label="Tingkat capaian (dibandingkan diri sendiri)" :options="\App\Support\AchievementLevel::OPTIONS" :value="$note->achievement_level" required />
            <x-form.select name="competency_id" label="Kompetensi terkait" :options="$competencies->mapWithKeys(fn ($c) => [$c->id => $c->name.' — '.$c->subject])->all()" :value="$note->competency_id" placeholder="Tidak terkait kompetensi tertentu"
                help="Bila dipilih, tingkat capaian ini ikut memperbarui penguasaan kompetensi siswa (bobot 30%, latihan 70%)." />
            <x-form.textarea name="next_steps" label="Rekomendasi langkah berikutnya" :value="$note->next_steps" rows="2" help="Apa yang sebaiknya dipelajari atau dilatih siswa selanjutnya." />
            <x-form.textarea name="home_support" label="Saran dukungan belajar di rumah (untuk orang tua)" :value="$note->home_support" rows="2" help="Contoh: Ajak anak menghitung uang kembalian saat belanja." />
            <fieldset class="mb-3">
                <legend class="fs-6 fw-semibold">Siapa yang dapat melihat catatan ini?</legend>
                <x-form.checkbox name="visible_to_parent" label="Orang tua" :checked="$note->visible_to_parent" />
                <x-form.checkbox name="visible_to_student" label="Siswa" :checked="$note->visible_to_student"
                    help="Siswa hanya dapat melihat bila orang tua juga mengizinkan siswa melihat perkembangannya." />
            </fieldset>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan catatan</button>
                <a href="{{ route('teacher.students.show', $student) }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
