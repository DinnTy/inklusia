<?php

namespace App\Http\Requests\Parent;

use App\Support\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Data minimal & non-medis. Tidak ada kolom diagnosis.
 */
class StudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isParent() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'share_preferences_with_teacher' => $this->boolean('share_preferences_with_teacher'),
            'share_progress_with_student' => $this->boolean('share_progress_with_student'),
            'create_account' => $this->boolean('create_account'),
            'prefers_simplified_text' => $this->boolean('prefers_simplified_text'),
            'prefers_step_by_step' => $this->boolean('prefers_step_by_step'),
        ]);
    }

    public function rules(): array
    {
        $student = $this->route('child');
        $accountId = $student?->user_id;
        $needsPassword = $this->boolean('create_account') && ! $accountId;

        return [
            'full_name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:50'],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:'.now()->subYears(30)->toDateString()],
            'education_level' => ['required', Rule::in(EducationLevel::schoolKeys())],
            'grade' => ['nullable', 'string', 'max:20'],
            'school_id' => ['nullable', 'integer', Rule::exists('schools', 'id')],
            'preferred_format_id' => ['nullable', 'integer', 'exists:learning_formats,id'],
            'communication_preferences' => ['nullable', 'string', 'max:1000'],
            'support_notes' => ['nullable', 'string', 'max:1000'],
            'learning_needs' => ['nullable', 'array'],
            'learning_needs.*' => ['integer', 'exists:learning_needs,id'],
            'share_preferences_with_teacher' => ['boolean'],
            'share_progress_with_student' => ['boolean'],
            'consent' => [$student ? 'nullable' : 'accepted'],
            ...\App\Services\Learning\LearningStyleService::rules(),

            // Akun login siswa (opsional).
            'create_account' => ['boolean'],
            'account_email' => [
                Rule::requiredIf($this->boolean('create_account') && ! $accountId), 'nullable', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($accountId),
            ],
            'account_password' => [$needsPassword ? 'required' : 'nullable', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name' => 'nama lengkap', 'nickname' => 'nama panggilan', 'birth_date' => 'tanggal lahir',
            'education_level' => 'jenjang', 'grade' => 'kelas', 'school_id' => 'sekolah',
            'preferred_format_id' => 'format belajar favorit', 'communication_preferences' => 'preferensi komunikasi',
            'support_notes' => 'catatan dukungan', 'consent' => 'persetujuan penggunaan data',
            'account_email' => 'email akun siswa', 'account_password' => 'kata sandi akun siswa',
        ];
    }
}
