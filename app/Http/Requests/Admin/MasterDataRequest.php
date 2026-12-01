<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var \App\Http\Controllers\Admin\MasterDataController $controller */
        $controller = $this->route()->getController();
        $table = $controller->table();
        $item = $this->route('item');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique($table, 'name')->ignore($item)],
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^bi-[a-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['icon.regex' => 'Ikon harus berupa nama Bootstrap Icons, contoh: bi-book.'];
    }
}
