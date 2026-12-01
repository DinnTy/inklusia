@extends('layouts.app')

@section('title', $child->exists ? 'Edit EduProfile' : 'Tambah EduProfile')

@section('content')
@php
    $selectedNeeds = collect(old('learning_needs', $child->exists ? $child->learningNeeds->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all();
@endphp
<x-page-header :title="$child->exists ? 'Edit profil '.$child->full_name : 'Tambah profil anak'"
    subtitle="Isi seperlunya. INKLUSIA tidak meminta informasi medis atau diagnosis."
    :breadcrumbs="['Dashboard' => route('parent.dashboard'), 'EduProfile' => route('parent.children.index'), ($child->exists ? 'Edit' : 'Tambah') => null]" />

<form method="POST" action="{{ $child->exists ? route('parent.children.update', $child) : route('parent.children.store') }}" novalidate>
    @csrf
    @if ($child->exists) @method('PUT') @endif
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0">Informasi dasar</h2></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8"><x-form.input name="full_name" label="Nama lengkap" :value="$child->full_name" required /></div>
                        <div class="col-md-4"><x-form.input name="nickname" label="Nama panggilan" :value="$child->nickname" /></div>
                        <div class="col-md-4"><x-form.input name="birth_date" type="date" label="Tanggal lahir" :value="$child->birth_date?->toDateString()" help="Opsional." /></div>
                        <div class="col-md-4"><x-form.select name="education_level" label="Jenjang" :options="\App\Support\EducationLevel::SCHOOL" :value="$child->education_level" required placeholder="Pilih" /></div>
                        <div class="col-md-4"><x-form.input name="grade" label="Kelas" :value="$child->grade" placeholder="Contoh: Kelas 3" /></div>
                    </div>
                    <x-form.select name="school_id" label="Sekolah" :value="$child->school_id" placeholder="Belum bersekolah / sekolah belum terdaftar"
                        :options="$schools->mapWithKeys(fn ($s) => [$s->id => $s->name.' — '.$s->city])->all()"
                        help="Sekolah belum ada di daftar? Minta admin menambahkannya." />
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0">Preferensi belajar & komunikasi</h2></div>
                <div class="card-body">
                    @include('partials.learning-style-fields', ['formats' => $formats, 'ranks' => $ranks, 'profile' => $child, 'you' => false])
                    <hr>
                    <x-form.textarea name="communication_preferences" label="Preferensi komunikasi" :value="$child->communication_preferences" rows="3"
                        help="Contoh: lebih nyaman dengan instruksi singkat, suka diberi contoh, perlu kontak mata, dsb." />
                    <fieldset class="mb-3">
                        <legend class="fs-6 fw-semibold">Kebutuhan dukungan pembelajaran</legend>
                        <p class="form-text mt-0">Pilih dukungan yang membantu anak belajar. Ini bukan diagnosis.</p>
                        <div class="row">
                            @foreach ($needs as $need)
                                <div class="col-md-6">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="learning_needs[]" value="{{ $need->id }}" id="need-{{ $need->id }}" @checked(in_array($need->id, $selectedNeeds, true))>
                                        <label class="form-check-label" for="need-{{ $need->id }}">{{ $need->name }}</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <x-form.textarea name="support_notes" label="Catatan tambahan untuk guru" :value="$child->support_notes" rows="3"
                        help="Hal praktis yang membantu, misalnya: duduk di depan, istirahat singkat setiap 20 menit." />
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4 border-primary">
                <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-shield-check me-1" aria-hidden="true"></i>Persetujuan penggunaan data</h2></div>
                <div class="card-body">
                    <x-form.checkbox name="share_preferences_with_teacher" label="Bagikan preferensi & kebutuhan dukungan ke guru yang ditugaskan"
                        :checked="$child->share_preferences_with_teacher" help="Hanya guru dengan penugasan aktif yang dapat melihat. Dapat dicabut kapan saja." />
                    <x-form.checkbox name="share_progress_with_student" label="Izinkan anak melihat catatan perkembangannya sendiri"
                        :checked="$child->share_progress_with_student" />
                    @unless ($child->exists)
                        <div class="form-check mt-3">
                            <input class="form-check-input @error('consent') is-invalid @enderror" type="checkbox" name="consent" id="consent" value="1" @checked(old('consent')) required>
                            <label class="form-check-label" for="consent">
                                Saya adalah orang tua/wali anak ini dan menyetujui data di atas disimpan di INKLUSIA sesuai <a href="{{ route('privacy') }}" target="_blank" rel="noopener">kebijakan privasi</a>. <span class="text-danger" aria-hidden="true">*</span>
                            </label>
                            @error('consent')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @else
                        <p class="small text-muted mb-0">Persetujuan terakhir diperbarui: {{ $child->consent_given_at?->translatedFormat('d F Y H:i') ?? '—' }}</p>
                    @endunless
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h2 class="h6 mb-0">Akun login siswa (opsional)</h2></div>
                <div class="card-body">
                    @if ($child->account)
                        <p class="small">Akun aktif: <strong>{{ $child->account->email }}</strong></p>
                        <x-form.input name="account_email" type="email" label="Ubah email login" :value="$child->account->email" />
                        <x-form.input name="account_password" type="password" label="Kata sandi baru" autocomplete="new-password" help="Kosongkan bila tidak diubah." />
                        <x-form.input name="account_password_confirmation" type="password" label="Ulangi kata sandi baru" autocomplete="new-password" />
                    @else
                        <x-form.checkbox name="create_account" label="Buatkan akun agar anak dapat masuk sendiri" :checked="false" data-toggle-target="#account-fields" />
                        <div id="account-fields">
                            <x-form.input name="account_email" type="email" label="Email login anak" autocomplete="off" />
                            <x-form.input name="account_password" type="password" label="Kata sandi" autocomplete="new-password" help="Minimal 8 karakter, berisi huruf dan angka." />
                            <x-form.input name="account_password_confirmation" type="password" label="Ulangi kata sandi" autocomplete="new-password" />
                        </div>
                    @endif
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary btn-lg">Simpan profil</button>
                <a href="{{ route('parent.children.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </div>
</form>
@endsection
