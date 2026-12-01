<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            // Siswa dibuat oleh orang tua, admin dibuat oleh admin.
            'role' => ['required', Rule::in(['parent', 'teacher'])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap', 'phone' => 'nomor telepon', 'role' => 'jenis akun',
            'password' => 'kata sandi', 'terms' => 'persetujuan kebijakan data',
        ];
    }
}
