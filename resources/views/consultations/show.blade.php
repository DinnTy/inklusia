@extends('layouts.app')

@section('title', $consultation->subject)

@section('content')
@php $me = auth()->user(); @endphp
<x-page-header :title="$consultation->subject"
    :subtitle="'Siswa: '.$consultation->student->full_name.' • '.($role === 'parent' ? 'Guru: '.$consultation->teacher->name : 'Orang tua: '.$consultation->parent->name)"
    :breadcrumbs="['Dashboard' => route('dashboard'), 'Konsultasi' => route($role.'.consultations.index'), 'Percakapan' => null]">
    <x-status-badge :status="$consultation->status" :label="$consultation->statusLabel()" class="align-self-center fs-6" />
</x-page-header>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body chat-thread bg-light" data-chat-thread role="log" aria-label="Riwayat percakapan" aria-live="polite">
                @foreach ($consultation->messages as $message)
                    @php $mine = $message->sender_id === $me->id; @endphp
                    <div class="d-flex mb-3 {{ $mine ? 'justify-content-end' : 'justify-content-start' }}">
                        <div class="chat-bubble {{ $mine ? 'mine' : 'theirs' }}">
                            <div class="small fw-semibold mb-1">{{ $mine ? 'Anda' : $message->sender->name }}</div>
                            <div>{{ $message->body }}</div>
                            <div class="chat-meta small mt-1 {{ $mine ? '' : 'text-muted' }}">
                                <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->translatedFormat('d M Y, H:i') }}</time>
                                @if ($mine)
                                    • {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="card-footer bg-white">
                @can('reply', $consultation)
                    <form method="POST" action="{{ route($role.'.consultations.reply', $consultation) }}">
                        @csrf
                        <label for="body" class="form-label fw-semibold">Tulis pesan</label>
                        <textarea name="body" id="body" rows="3" class="form-control @error('body') is-invalid @enderror" required maxlength="5000"
                                  data-submit-shortcut aria-describedby="body-help">{{ old('body') }}</textarea>
                        <div id="body-help" class="form-text">Tekan Ctrl + Enter untuk mengirim.</div>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="text-end mt-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>
                        </div>
                    </form>
                @else
                    <p class="mb-0 text-muted small"><i class="bi bi-lock me-1" aria-hidden="true"></i>Konsultasi telah ditutup. Ubah status menjadi berlangsung untuk melanjutkan.</p>
                @endcan
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3 {{ $consultation->isUpcoming() ? 'border-primary' : '' }}">
            <div class="card-header"><h2 class="h6 mb-0"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i>Jadwal konsultasi</h2></div>
            <div class="card-body">
                <dl class="small mb-0">
                    <dt>Jadwal ditetapkan guru</dt>
                    <dd>
                        @if ($consultation->scheduled_at)
                            <strong>{{ $consultation->scheduled_at->translatedFormat('l, d F Y • H:i') }}</strong>
                            <div>{{ $consultation->meetingModeLabel() }}</div>
                            @if ($consultation->meeting_location)
                                <div class="text-break">
                                    @if ($consultation->meeting_mode === 'online' && str_starts_with($consultation->meeting_location, 'http'))
                                        <a href="{{ $consultation->meeting_location }}" target="_blank" rel="noopener noreferrer">Buka tautan pertemuan <span class="visually-hidden">(tab baru)</span></a>
                                    @else
                                        {{ $consultation->meeting_location }}
                                    @endif
                                </div>
                            @endif
                        @else
                            <span class="text-muted">Belum dijadwalkan</span>
                        @endif
                    </dd>
                    <dt>Usulan waktu dari orang tua</dt><dd>{{ $consultation->preferred_at?->translatedFormat('l, d F Y H:i') ?? 'Tidak ditentukan' }}</dd>
                    <dt>Diajukan</dt><dd>{{ $consultation->created_at->translatedFormat('d F Y, H:i') }}</dd>
                    <dt>Jumlah pesan</dt><dd class="mb-0">{{ $consultation->messages->count() }}</dd>
                </dl>

                @if ($consultation->status !== 'closed')
                    <hr>
                    @if ($role === 'teacher')
                        <form method="POST" action="{{ route('teacher.consultations.schedule', $consultation) }}" novalidate>
                            @csrf
                            @method('PATCH')
                            <h3 class="h6">{{ $consultation->scheduled_at ? 'Ubah jadwal' : 'Tetapkan jadwal' }}</h3>
                            <x-form.input name="scheduled_at" type="datetime-local" label="Tanggal & waktu" required
                                :value="($consultation->scheduled_at ?? $consultation->preferred_at)?->format('Y-m-d\TH:i')" min="{{ now()->format('Y-m-d\TH:i') }}" />
                            <x-form.select name="meeting_mode" label="Cara pertemuan" required :options="\App\Models\Consultation::MEETING_MODES" :value="$consultation->meeting_mode ?? 'offline'" />
                            <x-form.input name="meeting_location" label="Tempat / tautan" :value="$consultation->meeting_location"
                                placeholder="Ruang guru lt. 1 / https://meet.jit.si/..." help="Wajib untuk tatap muka atau daring. Jitsi Meet dapat dipakai gratis." />
                            <button type="submit" class="btn btn-primary w-100">Simpan jadwal</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('parent.consultations.propose', $consultation) }}" novalidate>
                            @csrf
                            @method('PATCH')
                            <h3 class="h6">Usulkan waktu lain</h3>
                            <x-form.input name="preferred_at" type="datetime-local" label="Waktu yang diusulkan" required min="{{ now()->format('Y-m-d\TH:i') }}" />
                            <button type="submit" class="btn btn-outline-primary w-100">Kirim usulan</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
        @can('updateStatus', $consultation)
            <div class="card">
                <div class="card-body">
                    <h2 class="h6">Ubah status</h2>
                    <form method="POST" action="{{ route($role.'.consultations.status', $consultation) }}" class="d-flex gap-2">
                        @csrf
                        @method('PATCH')
                        <label for="status" class="visually-hidden">Status konsultasi</label>
                        <select name="status" id="status" class="form-select">
                            @foreach (\App\Models\Consultation::STATUSES as $key => $label)
                                @if ($role === 'teacher' || $key !== 'pending')
                                    <option value="{{ $key }}" @selected($consultation->status === $key)>{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-primary">Simpan</button>
                    </form>
                </div>
            </div>
        @endcan
        <p class="small text-muted mt-3"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Percakapan ini hanya dapat dibaca oleh Anda dan {{ $role === 'parent' ? 'guru' : 'orang tua' }} terkait.</p>
    </div>
</div>
@endsection
