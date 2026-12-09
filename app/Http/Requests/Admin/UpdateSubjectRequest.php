<?php

namespace App\Http\Requests\Admin;

use App\Models\Subject;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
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
        $subject = $this->route('subject');
        $ignoreId = $subject instanceof Subject ? $subject->id : null;

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('subjects', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(['Kejuruan Produktif', 'Muatan Umum', 'Produktif', 'Umum'])],
            'kategori' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'jurusan' => ['nullable', 'string', 'max:20'],
            'target_grade' => ['nullable', Rule::in(['10', '11', '12', 'all'])],
            'rombelTingkat' => ['nullable', 'string', 'max:100'],
            'hours_per_week' => ['nullable', 'integer', 'min:1', 'max:40'],
            'jamPerMinggu' => ['nullable', 'integer', 'min:1', 'max:40'],
            'kkm' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }
}
