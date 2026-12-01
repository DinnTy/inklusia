<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignmentRequest;
use App\Models\Role;
use App\Models\StudentProfile;
use App\Models\StudentTeacherAssignment;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Penugasan guru ke siswa. Penugasan ini menjadi dasar seluruh hak akses guru
 * terhadap data siswa, materi khusus, dan konsultasi.
 */
class AssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $assignments = StudentTeacherAssignment::query()
            ->with(['student:id,full_name,parent_id,school_id', 'student.school:id,name', 'teacher:id,name'])
            ->when($request->query('q'), function ($q, $t) {
                $q->where(fn ($w) => $w->whereHas('student', fn ($s) => $s->where('full_name', 'like', "%{$t}%"))
                    ->orWhereHas('teacher', fn ($s) => $s->where('name', 'like', "%{$t}%")));
            })
            ->latest()
            ->paginate(20)->withQueryString();

        return view('admin.assignments.index', [
            'assignments' => $assignments,
            'students' => StudentProfile::with('school:id,name')->orderBy('full_name')->get(['id', 'full_name', 'school_id', 'education_level']),
            'teachers' => User::withRole(Role::TEACHER)->where('status', 'active')->with('teacherProfile.school:id,name')->orderBy('name')->get(),
        ]);
    }

    public function store(AssignmentRequest $request): RedirectResponse
    {
        $assignment = StudentTeacherAssignment::create($request->validated() + [
            'assigned_by' => $request->user()->id,
            'is_active' => true,
        ]);
        ActivityLogger::log('assignment.created', 'Menugaskan guru ke siswa', $assignment);

        return back()->with('success', 'Penugasan guru berhasil dibuat.');
    }

    public function toggle(StudentTeacherAssignment $assignment): RedirectResponse
    {
        $assignment->update(['is_active' => ! $assignment->is_active]);
        ActivityLogger::log('assignment.toggled', 'Mengubah status penugasan', $assignment);

        return back()->with('success', $assignment->is_active ? 'Penugasan diaktifkan.' : 'Penugasan dinonaktifkan.');
    }

    public function destroy(StudentTeacherAssignment $assignment): RedirectResponse
    {
        $assignment->delete();
        ActivityLogger::log('assignment.deleted', 'Menghapus penugasan guru-siswa');

        return back()->with('success', 'Penugasan dihapus.');
    }
}
