<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\AccessibilityPreference;
use App\Models\ParentProfile;
use App\Models\Role;
use App\Models\School;
use App\Models\TeacherProfile;
use App\Models\User;
use App\Notifications\AccountActivated;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->when($request->query('role'), fn ($q, $r) => $q->withRole($r))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => new User(['status' => 'active']),
            'roles' => Role::where('slug', '!=', Role::STUDENT)->get(),
            'schools' => School::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'role_id' => Role::idFor($data['role']),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'status' => $data['status'],
                'email_verified_at' => now(),
            ]);
            $this->syncRoleProfile($user, $data);
            AccessibilityPreference::create(['user_id' => $user->id] + AccessibilityPreference::DEFAULTS);

            return $user;
        });

        ActivityLogger::log('user.created', "Admin membuat akun {$user->email}", $user);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        $user->load('teacherProfile');

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $user->isStudent() ? Role::all() : Role::where('slug', '!=', Role::STUDENT)->get(),
            'schools' => School::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if ($user->is($request->user()) && ($data['role'] !== Role::ADMIN || $data['status'] !== 'active')) {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan role atau menonaktifkan akun sendiri.']);
        }

        $wasPending = $user->status === 'pending';

        DB::transaction(function () use ($user, $data) {
            $user->fill([
                'role_id' => Role::idFor($data['role']),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'],
            ]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->save();
            $this->syncRoleProfile($user->fresh(), $data);
        });

        if ($wasPending && $data['status'] === 'active') {
            $user->notify(new AccountActivated);
        }

        ActivityLogger::log('user.updated', "Admin memperbarui akun {$user->email}", $user);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        $email = $user->email;
        $user->delete();
        ActivityLogger::log('user.deleted', "Admin menghapus akun {$email}");

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil dihapus.');
    }

    private function syncRoleProfile(User $user, array $data): void
    {
        if ($data['role'] === Role::TEACHER) {
            TeacherProfile::updateOrCreate(['user_id' => $user->id], [
                'school_id' => $data['school_id'] ?? null,
                'specialization' => $data['specialization'] ?? null,
            ]);
        }
        if ($data['role'] === Role::PARENT) {
            ParentProfile::firstOrCreate(['user_id' => $user->id]);
        }
    }
}
