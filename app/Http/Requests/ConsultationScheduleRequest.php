<?php

namespace App\Http\Requests;

use App\Models\Consultation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Guru menetapkan jadwal konsultasi (tanggal, cara pertemuan, lokasi/tautan).
 */
class ConsultationScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $consultation = $this->route('consultation');

        return $this->user()?->isTeacher()
            && $this->user()->can('updateStatus', $consultation)
            && $consultation->status !== 'closed';
    }

    public function rules(): array
    {
        return [
            'scheduled_at' => ['required', 'date', 'after:now'],
            'meeting_mode' => ['required', Rule::in(array_keys(Consultation::MEETING_MODES))],
            'meeting_location' => ['nullable', 'required_if:meeting_mode,online,offline', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'scheduled_at' => 'jadwal konsultasi',
            'meeting_mode' => 'cara pertemuan',
            'meeting_location' => 'tempat / tautan pertemuan',
        ];
    }

    public function messages(): array
    {
        return [
            'meeting_location.required_if' => 'Isi tempat pertemuan (tatap muka) atau tautan video call (daring).',
        ];
    }
}
