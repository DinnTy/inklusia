<?php

namespace App\Http\Requests\Teacher;

use App\Models\QuizQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi soal: setiap tipe punya aturan pilihan jawaban sendiri.
 */
class QuizQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('quiz')) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $type = $this->route('quiz')?->isFlashcard() ? 'flashcard' : $this->input('type');
        $options = collect((array) $this->input('options', []))
            ->map(fn ($o) => [
                'label' => trim((string) ($o['label'] ?? '')),
                'match_text' => trim((string) ($o['match_text'] ?? '')),
            ])
            ->filter(fn ($o) => $o['label'] !== '')
            ->values()->all();

        $this->merge(['type' => $type, 'options' => $options, 'correct' => $this->input('correct')]);
    }

    public function rules(): array
    {
        return [
            // Kartu flashcard hanya untuk latihan berjenis flashcard; kuis biasa hanya soal yang dinilai.
            'type' => ['required', Rule::in($this->route('quiz')?->isFlashcard()
                ? ['flashcard']
                : array_keys(\Illuminate\Support\Arr::except(QuizQuestion::TYPES, ['flashcard'])))],
            'prompt' => ['required', 'string', 'max:2000'],
            'hint' => ['nullable', 'string', 'max:1000'],
            'explanation' => [$this->input('type') === 'flashcard' ? 'required' : 'nullable', 'string', 'max:3000'],
            'points' => ['nullable', 'integer', 'between:1,10'],
            'options' => ['array', 'max:8'],
            'options.*.label' => ['required', 'string', 'max:500'],
            'options.*.match_text' => ['nullable', 'string', 'max:500'],
            'correct' => ['nullable'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $type = $this->input('type');
            $options = $this->input('options', []);
            $count = count($options);

            match ($type) {
                'multiple_choice' => $count < 2 || ! is_numeric($this->input('correct')) || (int) $this->input('correct') >= $count
                    ? $v->errors()->add('options', 'Isi minimal 2 pilihan dan tandai satu jawaban yang benar.') : null,
                'true_false' => ! in_array($this->input('correct'), ['true', 'false'], true)
                    ? $v->errors()->add('correct', 'Pilih apakah pernyataan ini benar atau salah.') : null,
                'matching' => $count < 2 || collect($options)->contains(fn ($o) => $o['match_text'] === '')
                    ? $v->errors()->add('options', 'Isi minimal 2 pasangan, masing-masing dengan pasangan di kolom kanan.') : null,
                'ordering' => $count < 2
                    ? $v->errors()->add('options', 'Isi minimal 2 langkah sesuai urutan yang benar.') : null,
                default => null,
            };
        });
    }

    public function attributes(): array
    {
        return ['prompt' => 'pertanyaan', 'hint' => 'petunjuk', 'explanation' => 'penjelasan', 'options.*.label' => 'pilihan'];
    }
}
