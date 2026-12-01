<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user()->studentProfile;
        abort_unless($student, 403, 'Profil siswa belum terhubung.');

        return view('student.history', [
            'accessLogs' => $student->accessLogs()->with(['material:id,title,slug', 'format'])->latest('accessed_at')->paginate(15, ['*'], 'akses'),
            'submissions' => $student->submissions()->with('activity:id,title,max_score')->latest('submitted_at')->paginate(10, ['*'], 'tugas'),
        ]);
    }
}
