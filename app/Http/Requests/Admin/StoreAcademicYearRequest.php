<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcademicYearRequest extends FormRequest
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
        $semester = $this->input('semester');

        return [
            'year' => ['nullable', 'string', 'max:9', Rule::unique('academic_years', 'year')->where('semester', $semester)],
            'tahun' => ['nullable', 'string', 'max:9', Rule::unique('academic_years', 'year')->where('semester', $semester)],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'status' => ['nullable', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
            'start_date' => ['nullable', 'string', 'max:50'],
            'end_date' => ['nullable', 'string', 'max:50'],
            'mulai' => ['nullable', 'string', 'max:50'],
            'selesai' => ['nullable', 'string', 'max:50'],
            'effective_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'totalHariEfektif' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
