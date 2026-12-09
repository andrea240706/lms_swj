<?php

namespace App\Http\Requests\Admin;

use App\Models\Department;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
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
        $department = $this->route('department');
        $ignoreId = $department instanceof Department ? $department->id : null;

        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('departments', 'code')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'head_of_department_id' => ['nullable', 'integer', 'exists:users,id'],
            'kepalaLab' => ['nullable', 'string', 'max:255'],
        ];
    }
}
