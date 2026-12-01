<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SchoolRequest;
use App\Models\School;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Daftar sekolah sederhana — hanya untuk afiliasi guru & siswa.
 * Fitur peta, koordinat, verifikasi, fasilitas, dan layanan sekolah sudah dihapus
 * (tabel lamanya dibiarkan, lihat docs/REDESIGN.md).
 */
class SchoolController extends Controller
{
    public function index(Request $request): View
    {
        $schools = School::query()
            ->filter($request->only(['q', 'level']))
            ->withCount(['students', 'teachers'])
            ->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('admin.schools.index', compact('schools'));
    }

    public function create(): View
    {
        return view('admin.schools.form', ['school' => new School]);
    }

    public function store(SchoolRequest $request): RedirectResponse
    {
        $school = School::create($request->validated() + [
            'created_by' => $request->user()->id,
            'verification_status' => 'verified',
        ]);

        ActivityLogger::log('school.created', "Menambahkan sekolah {$school->name}", $school);

        return redirect()->route('admin.schools.index')->with('success', 'Sekolah ditambahkan.');
    }

    public function edit(School $school): View
    {
        return view('admin.schools.form', compact('school'));
    }

    public function update(SchoolRequest $request, School $school): RedirectResponse
    {
        $school->update($request->validated());
        ActivityLogger::log('school.updated', "Memperbarui sekolah {$school->name}", $school);

        return redirect()->route('admin.schools.index')->with('success', 'Data sekolah diperbarui.');
    }

    public function destroy(School $school): RedirectResponse
    {
        $name = $school->name;
        // FK guru & siswa memakai nullOnDelete: relasi dikosongkan, profil tidak terhapus.
        $school->delete();
        ActivityLogger::log('school.deleted', "Menghapus sekolah {$name}");

        return redirect()->route('admin.schools.index')->with('success', 'Sekolah dihapus.');
    }
}
