<?php

namespace App\Http\Requests\Teacher;

use App\Models\Quiz;
use App\Support\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class QuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('teacher', 'admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'show_hints' => $this->boolean('show_hints'),
            'students' => $this->input('students', []),
        ]);
        if ($this->user()?->isAdmin()) {
            $this->merge(['visibility' => 'public', 'students' => []]);
        }
    }

    public function rules(): array
    {
        $user = $this->user();
        $allowedStudents = $user && $user->isTeacher() ? $user->relatedStudentIds() : [];

        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(array_keys(Quiz::TYPES))],
            'education_level' => ['required', Rule::in(EducationLevel::materialKeys())],
            'difficulty_level' => ['required', 'integer', Rule::in(array_keys(EducationLevel::DIFFICULTY))],
            'learning_material_id' => ['nullable', 'integer', Rule::exists('learning_materials', 'id')],
            'competency_id' => ['nullable', 'integer', 'exists:competencies,id'],
            'visibility' => ['required', Rule::in(['public', 'assigned'])],
            'is_published' => ['boolean'],
            'show_hints' => ['boolean'],
            'passing_score' => ['required', 'integer', 'between:10,100'],
            'students' => ['nullable', 'array'],
            'students.*' => ['integer', Rule::in($allowedStudents)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->input('visibility') === 'assigned' && empty($this->input('students')) && $this->user()?->isTeacher()) {
                $v->errors()->add('students', 'Pilih minimal satu siswa untuk latihan khusus, atau jadikan latihan publik.');
            }
            // Guru hanya dapat menautkan materi yang boleh ia lihat.
            if ($id = $this->input('learning_material_id')) {
                $ok = \App\Models\LearningMaterial::visibleTo($this->user())->whereKey($id)->exists();
                if (! $ok) {
                    $v->errors()->add('learning_material_id', 'Materi tidak ditemukan atau tidak dapat Anda akses.');
                }
            }
        });
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul', 'type' => 'jenis', 'education_level' => 'jenjang', 'difficulty_level' => 'tingkat kesulitan',
            'learning_material_id' => 'materi terkait', 'competency_id' => 'kompetensi', 'passing_score' => 'batas tuntas',
            'students' => 'siswa',
        ];
    }
}
