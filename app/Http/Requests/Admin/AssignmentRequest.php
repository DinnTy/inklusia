<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'student_profile_id' => ['required', 'integer', 'exists:student_profiles,id'],
            'teacher_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where('role_id', Role::idFor(Role::TEACHER)),
                Rule::unique('student_teacher_assignments', 'teacher_id')->where('student_profile_id', $this->input('student_profile_id')),
            ],
            'subject' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'teacher_id.unique' => 'Guru tersebut sudah ditugaskan untuk siswa ini.',
            'teacher_id.exists' => 'Pilih akun dengan role guru.',
        ];
    }
}
