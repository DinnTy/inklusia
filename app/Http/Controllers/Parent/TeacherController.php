<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\StudentTeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherController extends Controller
{
    /** Daftar guru yang terhubung dengan anak-anak orang tua. */
    public function index(Request $request): View
    {
        $assignments = StudentTeacherAssignment::query()
            ->whereIn('student_profile_id', $request->user()->children()->pluck('id'))
            ->where('is_active', true)
            ->with(['teacher.teacherProfile.school:id,name', 'student:id,full_name'])
            ->get()
            ->groupBy('teacher_id');

        return view('parent.teachers.index', compact('assignments'));
    }
}
