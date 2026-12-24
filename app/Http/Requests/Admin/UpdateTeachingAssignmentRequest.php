<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTeachingAssignmentRequest extends FormRequest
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
            'academic_year_id' => ['nullable', 'integer', 'exists:academic_years,id'],
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'rombel_ids' => ['nullable', 'array'],
            'rombel_ids.*' => ['integer', 'exists:rombels,id'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'hours_per_week' => ['nullable', 'integer', 'min:1', 'max:40'],
            'room' => ['nullable', 'string', 'max:100'],
            'guruName' => ['nullable', 'string', 'max:255'],
            'teacher_name' => ['nullable', 'string', 'max:255'],
            'mapel' => ['nullable', 'string', 'max:255'],
            'subject_name' => ['nullable', 'string', 'max:255'],
            'rombel' => ['nullable', 'string', 'max:100'],
            'rombelList' => ['nullable', 'array'],
            'rombelList.*' => ['string', 'max:100'],
            'totalJam' => ['nullable', 'integer', 'min:1', 'max:40'],
            'ruang' => ['nullable', 'string', 'max:100'],
        ];
    }
}
