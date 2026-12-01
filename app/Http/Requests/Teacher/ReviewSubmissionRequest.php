<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('review', $this->route('submission')) ?? false;
    }

    public function rules(): array
    {
        $max = $this->route('submission')?->activity?->max_score ?? 100;

        return [
            'status' => ['required', Rule::in(['needs_revision', 'completed'])],
            'score' => ['nullable', 'integer', 'min:0', 'max:'.$max],
            'feedback' => ['required', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return ['score' => 'skor', 'feedback' => 'umpan balik'];
    }
}
