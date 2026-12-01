<?php

namespace App\Http\Requests;

use App\Models\StudentProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isParent() ?? false;
    }

    public function rules(): array
    {
        return [
            'student_profile_id' => ['required', 'integer', Rule::in($this->user()->children()->pluck('id')->all())],
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:5000'],
            'preferred_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    /**
     * Validasi tambahan setelah aturan dasar (kompatibel Laravel 10).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $student = StudentProfile::find($this->integer('student_profile_id'));
            $assigned = $student?->teachers()->whereKey($this->integer('teacher_id'))->exists();
            if (! $assigned) {
                $validator->errors()->add('teacher_id', 'Guru yang dipilih tidak ditugaskan untuk anak tersebut.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'student_profile_id' => 'anak', 'teacher_id' => 'guru', 'subject' => 'topik',
            'message' => 'pesan', 'preferred_at' => 'jadwal yang diinginkan',
        ];
    }
}
