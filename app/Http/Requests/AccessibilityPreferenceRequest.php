<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccessibilityPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        foreach (['high_contrast', 'readable_font', 'underline_links', 'reduce_motion', 'dyslexia_mode', 'reading_guide'] as $flag) {
            $this->merge([$flag => $this->boolean($flag)]);
        }
        if (! $this->filled('tts_rate')) {
            $this->merge(['tts_rate' => 100]);
        }
    }

    public function rules(): array
    {
        return [
            'font_scale' => ['required', 'integer', Rule::in([100, 115, 130, 150])],
            'high_contrast' => ['boolean'],
            'text_spacing' => ['required', Rule::in(['normal', 'wide'])],
            'readable_font' => ['boolean'],
            'underline_links' => ['boolean'],
            'reduce_motion' => ['boolean'],
            'dyslexia_mode' => ['boolean'],
            'reading_guide' => ['boolean'],
            'tts_rate' => ['nullable', 'integer', 'between:50,150'],
        ];
    }
}
