<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('submit', $this->route('activity')) ?? false;
    }

    public function rules(): array
    {
        $format = $this->route('activity')?->response_format ?? 'any';

        return [
            'answer' => [$format === 'text' ? 'required' : 'nullable', 'string', 'max:10000'],
            'file' => [
                $format === 'file' ? 'required' : 'nullable', 'file',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx,mp3,m4a,mp4',
                'max:'.config('inklusia.upload_limits.submission'),
            ],
        ];
    }

    /**
     * Validasi tambahan setelah aturan dasar (kompatibel Laravel 10).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! filled($this->input('answer')) && ! $this->hasFile('file')) {
                $validator->errors()->add('answer', 'Tuliskan jawaban atau unggah file.');
            }
        });
    }

    public function attributes(): array
    {
        return ['answer' => 'jawaban', 'file' => 'file jawaban'];
    }
}
