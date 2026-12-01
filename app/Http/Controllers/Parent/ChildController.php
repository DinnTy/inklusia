<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Parent\StudentProfileRequest;
use App\Models\AccessibilityPreference;
use App\Models\LearningFormat;
use App\Models\LearningNeed;
use App\Models\Role;
use App\Models\School;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Learning\LearningStyleService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * EduProfile — profil, preferensi belajar, dan persetujuan data anak.
 */
class ChildController extends Controller
{
    public function index(Request $request): View
    {
        $children = $request->user()->children()
            ->with(['school:id,name', 'preferredFormat', 'learningNeeds', 'teachers:id,name', 'account:id,email'])
            ->orderBy('full_name')->get();

        return view('parent.children.index', compact('children'));
    }

    public function create(): View
    {
        return view('parent.children.form', $this->formData(new StudentProfile([
            'share_progress_with_student' => true,
        ])));
    }

    public function store(StudentProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $child = DB::transaction(function () use ($data, $request) {
            $child = StudentProfile::create($this->profileAttributes($data) + [
                'parent_id' => $request->user()->id,
                'consent_given_at' => now(),
            ]);
            $child->learningNeeds()->sync($data['learning_needs'] ?? []);
            app(LearningStyleService::class)->sync($child, $data);
            $this->syncAccount($child, $data);

            return $child;
        });

        ActivityLogger::log('student.created', 'Orang tua membuat profil siswa', $child);

        return redirect()->route('parent.children.show', $child)->with('success', 'Profil anak berhasil dibuat.');
    }

    public function show(StudentProfile $child): View
    {
        $this->authorize('update', $child);
        $child->load(['school', 'preferredFormat', 'learningNeeds', 'teachers.teacherProfile.school', 'account']);

        return view('parent.children.show', compact('child'));
    }

    public function edit(StudentProfile $child): View
    {
        $this->authorize('update', $child);
        $child->load('learningNeeds', 'account');

        return view('parent.children.form', $this->formData($child));
    }

    public function update(StudentProfileRequest $request, StudentProfile $child): RedirectResponse
    {
        $this->authorize('update', $child);
        $data = $request->validated();

        DB::transaction(function () use ($child, $data) {
            $attributes = $this->profileAttributes($data);
            $consentChanged = $child->share_preferences_with_teacher !== $data['share_preferences_with_teacher']
                || $child->share_progress_with_student !== $data['share_progress_with_student'];
            if ($consentChanged) {
                $attributes['consent_given_at'] = now();
            }
            $child->update($attributes);
            $child->learningNeeds()->sync($data['learning_needs'] ?? []);
            app(LearningStyleService::class)->sync($child, $data);
            $this->syncAccount($child, $data);
        });

        ActivityLogger::log('student.updated', 'Orang tua memperbarui profil siswa', $child);

        return redirect()->route('parent.children.show', $child)->with('success', 'Profil anak diperbarui.');
    }

    public function destroy(StudentProfile $child): RedirectResponse
    {
        $this->authorize('delete', $child);

        DB::transaction(function () use ($child) {
            $account = $child->account;
            $child->delete();
            $account?->delete();
        });

        ActivityLogger::log('student.deleted', 'Orang tua menghapus profil siswa beserta datanya');

        return redirect()->route('parent.children.index')->with('success', 'Profil anak dan seluruh data terkait telah dihapus.');
    }

    private function profileAttributes(array $data): array
    {
        return Arr::only($data, [
            'full_name', 'nickname', 'birth_date', 'education_level', 'grade', 'school_id',
            'preferred_format_id', 'communication_preferences', 'support_notes',
            'share_preferences_with_teacher', 'share_progress_with_student',
        ]);
    }

    /** Membuat / memperbarui akun login siswa (opsional). */
    private function syncAccount(StudentProfile $child, array $data): void
    {
        if ($child->user_id) {
            $updates = array_filter([
                'name' => $data['full_name'],
                'email' => $data['account_email'] ?? null,
                'password' => $data['account_password'] ?? null,
            ]);
            $child->account?->update($updates);

            return;
        }

        if (! ($data['create_account'] ?? false)) {
            return;
        }

        $account = User::create([
            'role_id' => Role::idFor(Role::STUDENT),
            'name' => $data['full_name'],
            'email' => $data['account_email'],
            'password' => $data['account_password'],
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        AccessibilityPreference::create(['user_id' => $account->id] + AccessibilityPreference::DEFAULTS);
        $child->update(['user_id' => $account->id]);
    }

    private function formData(StudentProfile $child): array
    {
        return [
            'child' => $child,
            'schools' => School::orderBy('name')->get(['id', 'name', 'city', 'education_level']),
            'formats' => LearningFormat::orderBy('id')->get(),
            'ranks' => app(LearningStyleService::class)->currentRanks($child),
            'needs' => LearningNeed::orderBy('name')->get(),
        ];
    }
}
