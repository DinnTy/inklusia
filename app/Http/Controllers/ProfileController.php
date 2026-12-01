<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccessibilityPreferenceRequest;
use App\Http\Requests\PasswordUpdateRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\AccessibilityPreference;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('parentProfile', 'teacherProfile.school', 'accessibilityPreference');

        return view('profile.edit', [
            'user' => $user,
            'a11ySettings' => AccessibilityPreference::settingsFor($user),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $user->fill(Arr::only($data, ['name', 'email', 'phone']));
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            $user->save();

            if ($user->isParent()) {
                $user->parentProfile()->updateOrCreate([], Arr::only($data, ['address', 'city', 'preferred_contact']));
            }
            if ($user->isTeacher()) {
                $user->teacherProfile()->updateOrCreate([], Arr::only($data, ['nip', 'specialization', 'bio']));
            }
        });

        ActivityLogger::log('profile.updated', 'Memperbarui profil akun');

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function password(PasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->update(['password' => $request->validated('password')]);
        ActivityLogger::log('profile.password', 'Mengubah kata sandi');

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }

    /** Simpan preferensi aksesibilitas (dipakai form profil & toolbar via fetch). */
    public function accessibility(AccessibilityPreferenceRequest $request): RedirectResponse|JsonResponse
    {
        $pref = AccessibilityPreference::updateOrCreate(
            ['user_id' => $request->user()->id],
            $request->validated()
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Preferensi aksesibilitas tersimpan.', 'data' => $pref]);
        }

        return back()->with('success', 'Preferensi aksesibilitas tersimpan.');
    }
}
