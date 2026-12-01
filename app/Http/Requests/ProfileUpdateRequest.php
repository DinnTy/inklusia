<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', Rule::unique('users')->ignore($this->user()->id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ];

        if ($this->user()->isParent()) {
            $rules += [
                'address' => ['nullable', 'string', 'max:255'],
                'city' => ['nullable', 'string', 'max:100'],
                'preferred_contact' => ['required', Rule::in(['platform', 'email', 'phone'])],
            ];
        }

        if ($this->user()->isTeacher()) {
            $rules += [
                'nip' => ['nullable', 'string', 'max:30'],
                'specialization' => ['nullable', 'string', 'max:150'],
                'bio' => ['nullable', 'string', 'max:1000'],
            ];
        }

        return $rules;
    }
}
