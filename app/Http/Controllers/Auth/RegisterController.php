<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\AccessibilityPreference;
use App\Models\ParentProfile;
use App\Models\Role;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $isTeacher = $data['role'] === Role::TEACHER;
        $needsApproval = $isTeacher && config('inklusia.teacher_requires_approval');

        $user = DB::transaction(function () use ($data, $isTeacher, $needsApproval) {
            $user = User::create([
                'role_id' => Role::idFor($data['role']),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'status' => $needsApproval ? 'pending' : 'active',
            ]);

            $isTeacher
                ? TeacherProfile::create(['user_id' => $user->id])
                : ParentProfile::create(['user_id' => $user->id]);

            AccessibilityPreference::create(['user_id' => $user->id] + AccessibilityPreference::DEFAULTS);

            return $user;
        });

        event(new Registered($user));
        ActivityLogger::log('auth.register', "Pendaftaran akun baru ({$data['role']})", $user, $user->id);

        if ($needsApproval) {
            return redirect()->route('login')->with('status',
                'Pendaftaran guru berhasil. Akun Anda akan aktif setelah diverifikasi admin.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Selamat datang di INKLUSIA, '.$user->name.'!');
    }
}
