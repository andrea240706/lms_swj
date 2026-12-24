<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateScheduleRequest extends FormRequest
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
            'teaching_assignment_id' => ['nullable', 'integer', 'exists:teaching_assignments,id'],
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'day' => ['nullable', 'string', 'max:20'],
            'hari' => ['nullable', 'string', 'max:20'],
            'time_slot' => ['nullable', 'string', 'max:50'],
            'jamKe' => ['nullable', 'string', 'max:50'],
            'start_time' => ['nullable', 'string', 'max:8'],
            'end_time' => ['nullable', 'string', 'max:8'],
            'room' => ['nullable', 'string', 'max:100'],
            'ruang' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:20'],
            'rombel' => ['nullable', 'string', 'max:100'],
            'mapel' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'guru' => ['nullable', 'string', 'max:255'],
            'teacher' => ['nullable', 'string', 'max:255'],
        ];
    }
}
