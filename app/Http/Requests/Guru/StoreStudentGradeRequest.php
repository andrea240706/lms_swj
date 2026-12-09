<?php

namespace App\Http\Requests\Guru;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreStudentGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['guru', 'teacher', 'admin'], true);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'predicate' => ['nullable', 'string', 'max:5'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
