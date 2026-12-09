<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateHomeroomRequest extends FormRequest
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
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'rombel' => ['nullable', 'string', 'max:100'],
            'homeroom_teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'waliName' => ['nullable', 'string', 'max:255'],
            'ruang' => ['nullable', 'string', 'max:100'],
        ];
    }
}
