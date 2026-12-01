<?php

namespace App\Http\Requests\Teacher;

use App\Support\AchievementLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgressNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('writeProgress', $this->route('student')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'visible_to_parent' => $this->boolean('visible_to_parent'),
            'visible_to_student' => $this->boolean('visible_to_student'),
        ]);
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:180'],
            'note' => ['required', 'string', 'max:5000'],
            'achievement_level' => ['required', 'integer', Rule::in(array_keys(AchievementLevel::OPTIONS))],
            'observed_on' => ['required', 'date', 'before_or_equal:today'],
            'visible_to_parent' => ['boolean'],
            'visible_to_student' => ['boolean'],
            'competency_id' => ['nullable', 'integer', 'exists:competencies,id'],
            'next_steps' => ['nullable', 'string', 'max:2000'],
            'home_support' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'subject' => 'mata pelajaran', 'title' => 'judul catatan', 'note' => 'catatan',
            'achievement_level' => 'tingkat capaian', 'observed_on' => 'tanggal pengamatan',
            'competency_id' => 'kompetensi', 'next_steps' => 'langkah berikutnya', 'home_support' => 'dukungan belajar di rumah',
        ];
    }
}
