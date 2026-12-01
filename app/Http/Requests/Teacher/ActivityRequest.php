<?php

namespace App\Http\Requests\Teacher;

use App\Models\LearningActivity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    public function rules(): array
    {
        $user = $this->user();

        return [
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['required', 'string', 'max:10000'],
            'type' => ['required', Rule::in(array_keys(LearningActivity::TYPES))],
            'response_format' => ['required', Rule::in(array_keys(LearningActivity::RESPONSE_FORMATS))],
            'learning_material_id' => ['nullable', 'integer', Rule::exists('learning_materials', 'id')->where('author_id', $user->id)],
            'due_at' => ['nullable', 'date'],
            'max_score' => ['required', 'integer', 'min:1', 'max:1000'],
            'students' => ['required', 'array', 'min:1'],
            'students.*' => ['integer', Rule::in($user->relatedStudentIds())],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul', 'instructions' => 'instruksi', 'type' => 'jenis aktivitas',
            'response_format' => 'format jawaban', 'learning_material_id' => 'materi terkait',
            'due_at' => 'batas waktu', 'max_score' => 'skor maksimal', 'students' => 'siswa',
        ];
    }
}
