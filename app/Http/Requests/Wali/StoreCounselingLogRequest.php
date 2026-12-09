<?php

namespace App\Http\Requests\Wali;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCounselingLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['wali_kelas', 'wali', 'admin'], true);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'rombel_id' => ['nullable', 'integer', 'exists:rombels,id'],
            'date' => ['required', 'date'],
            'type' => ['required', 'string', 'max:50'],
            'note' => ['required', 'string', 'max:2000'],
            'action' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
