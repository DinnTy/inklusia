<?php

namespace App\Http\Requests\Admin;

use App\Support\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $school = $this->route('school');

        return [
            'name' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'digits:8', Rule::unique('schools', 'npsn')->ignore($school?->id)],
            'education_level' => ['required', Rule::in(EducationLevel::schoolKeys())],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Kolom address di database wajib (NOT NULL) — simpan string kosong bila tidak diisi.
        $this->merge(['address' => (string) $this->input('address', '')]);
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if (is_array($data)) {
            $data['address'] = $data['address'] ?? '';
        }

        return $data;
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama sekolah', 'education_level' => 'jenjang',
            'address' => 'alamat', 'city' => 'kota/kabupaten', 'province' => 'provinsi',
        ];
    }
}
