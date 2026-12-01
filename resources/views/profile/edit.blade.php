@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<x-page-header title="Profil & Preferensi" subtitle="Kelola informasi akun, keamanan, dan preferensi aksesibilitas."
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Profil' => null]" />

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><h2 class="h6 mb-0">Informasi akun</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form.input name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />
                    <div class="row">
                        <div class="col-md-6"><x-form.input name="email" type="email" label="Email" :value="$user->email" required autocomplete="email"
                            :help="$user->hasVerifiedEmail() ? 'Email terverifikasi.' : 'Email belum terverifikasi.'" /></div>
                        <div class="col-md-6"><x-form.input name="phone" type="tel" label="Nomor telepon" :value="$user->phone" autocomplete="tel" /></div>
                    </div>

                    @if ($user->isParent())
                        <x-form.input name="address" label="Alamat" :value="$user->parentProfile?->address" autocomplete="street-address" />
                        <div class="row">
                            <div class="col-md-6"><x-form.input name="city" label="Kota / kabupaten" :value="$user->parentProfile?->city" /></div>
                            <div class="col-md-6"><x-form.select name="preferred_contact" label="Preferensi komunikasi" required :value="$user->parentProfile?->preferred_contact ?? 'platform'"
                                :options="['platform' => 'Melalui INKLUSIA', 'email' => 'Email', 'phone' => 'Telepon']" /></div>
                        </div>
                    @endif

                    @if ($user->isTeacher())
                        <div class="row">
                            <div class="col-md-6"><x-form.input name="nip" label="NIP / NUPTK" :value="$user->teacherProfile?->nip" /></div>
                            <div class="col-md-6"><x-form.input name="specialization" label="Bidang keahlian" :value="$user->teacherProfile?->specialization" /></div>
                        </div>
                        <x-form.textarea name="bio" label="Bio singkat" :value="$user->teacherProfile?->bio" rows="3" />
                        <p class="small text-muted">Sekolah: <strong>{{ $user->teacherProfile?->school?->name ?? 'Belum ditetapkan admin' }}</strong></p>
                    @endif

                    <button type="submit" class="btn btn-primary">Simpan profil</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Ubah kata sandi</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('profile.password') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-form.input name="current_password" type="password" label="Kata sandi saat ini" required autocomplete="current-password" />
                    <div class="row">
                        <div class="col-md-6"><x-form.input name="password" type="password" label="Kata sandi baru" required autocomplete="new-password" help="Minimal 8 karakter, berisi huruf dan angka." /></div>
                        <div class="col-md-6"><x-form.input name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password" /></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Ubah kata sandi</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-universal-access me-1" aria-hidden="true"></i>Preferensi aksesibilitas</h2></div>
            <div class="card-body">
                <p class="small text-muted">Pengaturan ini tersimpan di akun dan diterapkan di setiap perangkat saat Anda masuk.</p>
                <form method="POST" action="{{ route('profile.accessibility') }}">
                    @csrf
                    @method('PUT')
                    <x-form.select name="font_scale" label="Ukuran teks" :value="$a11ySettings['font_scale']" required
                        :options="[100 => 'Normal (100%)', 115 => 'Besar (115%)', 130 => 'Lebih besar (130%)', 150 => 'Sangat besar (150%)']" />
                    <x-form.select name="text_spacing" label="Jarak teks" :value="$a11ySettings['text_spacing']" required
                        :options="['normal' => 'Normal', 'wide' => 'Lebar']" />
                    <x-form.checkbox name="high_contrast" label="Kontras tinggi" :checked="$a11ySettings['high_contrast']" id="p-high_contrast" />
                    <x-form.checkbox name="readable_font" label="Huruf mudah dibaca" :checked="$a11ySettings['readable_font']" id="p-readable_font" />
                    <x-form.checkbox name="underline_links" label="Garis bawahi tautan" :checked="$a11ySettings['underline_links']" id="p-underline_links" />
                    <x-form.checkbox name="reduce_motion" label="Kurangi animasi" :checked="$a11ySettings['reduce_motion']" id="p-reduce_motion" />
                    <button type="submit" class="btn btn-primary">Simpan preferensi</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
