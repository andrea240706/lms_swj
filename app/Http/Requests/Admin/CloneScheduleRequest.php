<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CloneScheduleRequest extends FormRequest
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
            'from_rombel_id' => ['required', 'integer', 'exists:rombels,id'],
            'to_rombel_id' => ['required', 'integer', 'different:from_rombel_id', 'exists:rombels,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to_rombel_id.different' => 'Rombel tujuan tidak boleh sama dengan rombel sumber.',
        ];
    }
}
