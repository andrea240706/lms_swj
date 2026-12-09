<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRombelRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'jurusan' => ['nullable', 'string', 'max:20'],
            'grade_level' => ['nullable', 'string', 'max:5'],
            'tingkat' => ['nullable', 'string', 'max:50'],
            'homeroom_teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'wali' => ['nullable', 'string', 'max:255'],
            'room' => ['nullable', 'string', 'max:100'],
            'ruang' => ['nullable', 'string', 'max:100'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'kapasitas' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
