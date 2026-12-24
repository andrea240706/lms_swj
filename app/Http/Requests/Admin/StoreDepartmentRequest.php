<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'head_of_department_id' => ['nullable', 'integer', 'exists:users,id'],
            'kepalaLab' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode program wajib diisi.',
            'code.max' => 'Kode program maksimal 20 karakter.',
            'code.unique' => 'Kode program sudah digunakan.',
            'name.required' => 'Nama program wajib diisi.',
            'name.max' => 'Nama program maksimal 255 karakter.',
        ];
    }
}
