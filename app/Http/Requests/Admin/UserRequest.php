<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $creating = $user === null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'lowercase', 'max:150', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            // Akun siswa dibuat melalui profil anak oleh orang tua.
            'role' => ['required', Rule::in([Role::ADMIN, Role::TEACHER, Role::PARENT, ...($creating ? [] : [Role::STUDENT])])],
            'status' => ['required', Rule::in(['active', 'pending', 'suspended'])],
            'password' => [$creating ? 'required' : 'nullable', 'confirmed', Password::min(8)->letters()->numbers()],
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'specialization' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'role' => 'role', 'password' => 'kata sandi', 'school_id' => 'sekolah'];
    }
}
