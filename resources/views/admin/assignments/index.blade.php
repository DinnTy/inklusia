@extends('layouts.app')

@section('title', 'Penugasan Guru–Siswa')

@section('content')
<x-page-header title="Penugasan Guru–Siswa"
    subtitle="Penugasan menentukan guru mana yang boleh melihat data siswa, membagikan materi khusus, dan menerima konsultasi orang tua."
    :breadcrumbs="['Dashboard' => route('admin.dashboard'), 'Penugasan' => null]" />

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h2 class="h6 mb-0">Buat penugasan</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.assignments.store') }}" novalidate>
                    @csrf
                    <x-form.select name="student_profile_id" label="Siswa" required placeholder="Pilih siswa"
                        :options="$students->mapWithKeys(fn ($s) => [$s->id => $s->full_name.' — '.$s->levelLabel().($s->school ? ' ('.$s->school->name.')' : '')])->all()" />
                    <x-form.select name="teacher_id" label="Guru" required placeholder="Pilih guru"
                        :options="$teachers->mapWithKeys(fn ($t) => [$t->id => $t->name.($t->teacherProfile?->school ? ' ('.$t->teacherProfile->school->name.')' : '')])->all()" />
                    <x-form.input name="subject" label="Mata pelajaran / peran" placeholder="Contoh: Guru pendamping khusus" />
                    <button type="submit" class="btn btn-primary w-100">Tugaskan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <form method="GET" class="mb-3 d-flex gap-2" role="search">
            <label for="q" class="visually-hidden">Cari nama siswa atau guru</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama siswa atau guru">
            <button class="btn btn-outline-primary" type="submit" data-no-spinner="1">Cari</button>
        </form>
        <div class="card">
            @if ($assignments->isEmpty())
                <x-empty-state icon="bi-diagram-3" title="Belum ada penugasan" message="Tugaskan guru ke siswa agar dapat saling terhubung." />
            @else
                <div class="table-responsive">
                    <table class="table mb-0">
                        <caption class="visually-hidden">Daftar penugasan</caption>
                        <thead class="table-light"><tr><th scope="col">Siswa</th><th scope="col">Guru</th><th scope="col">Peran</th><th scope="col">Status</th><th scope="col" class="text-end">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($assignments as $a)
                                <tr>
                                    <td>{{ $a->student->full_name }}<div class="small text-muted">{{ $a->student->school?->name ?? 'Sekolah belum diisi' }}</div></td>
                                    <td>{{ $a->teacher->name }}</td>
                                    <td class="small">{{ $a->subject ?? '—' }}</td>
                                    <td><x-status-badge :status="$a->is_active ? 'active' : 'suspended'" :label="$a->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                                    <td class="text-end text-nowrap">
                                        <form method="POST" action="{{ route('admin.assignments.toggle', $a) }}" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                        <x-delete-button :action="route('admin.assignments.destroy', $a)" confirm="Hapus penugasan ini? Guru tidak lagi dapat mengakses data siswa tersebut." />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="mt-3">{{ $assignments->links() }}</div>
    </div>
</div>
@endsection
