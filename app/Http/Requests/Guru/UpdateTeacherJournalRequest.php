<?php

namespace App\Http\Requests\Guru;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherJournalRequest extends FormRequest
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
            'teaching_assignment_id' => ['nullable', 'integer', 'exists:teaching_assignments,id'],
            'meeting_id' => ['nullable', 'integer', 'exists:meetings,id'],
            'date' => ['required', 'date'],
            'topic' => ['required', 'string', 'max:180'],
            'journal_status' => ['required', Rule::in(['Tertib Terisi', 'Belum Terisi'])],
            'module_status' => ['required', Rule::in(['Lengkap', 'Belum Lengkap'])],
            'evaluation' => ['nullable', 'string', 'max:30'],
        ];
    }
}
