<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'name' => ['nullable', 'required_without:class_mode', 'string', 'max:100'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'department_id' => ['nullable', 'required_with:class_mode', 'integer', 'exists:departments,id'],
            'jurusan' => ['nullable', 'required_with:class_mode', 'string', 'max:20'],
            'grade_level' => ['nullable', 'required_with:class_mode', Rule::in(['10', '11', '12'])],
            'class_mode' => ['nullable', Rule::in(['single', 'parallel'])],
            'parallel_code' => ['nullable', 'required_if:class_mode,parallel', 'string', 'regex:/^[A-Z]$/'],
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
