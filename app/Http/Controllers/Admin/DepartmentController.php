<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDepartmentRequest;
use App\Http\Requests\Admin\UpdateDepartmentRequest;
use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;

class DepartmentController extends Controller
{
    use ResolvesLmsEntities;

    public function store(StoreDepartmentRequest $request): RedirectResponse
    {
        Department::create($this->payload($request));

        notify()->success()->title('Berhasil')->message('Program keahlian berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($this->payload($request));

        notify()->success()->title('Berhasil')->message('Program keahlian berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(Department $department): RedirectResponse
    {
        $department->delete();

        notify()->success()->title('Berhasil')->message('Program keahlian berhasil dihapus.')->send();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FormRequest $request): array
    {
        $data = $request->validated();

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'head_of_department_id' => $data['head_of_department_id']
                ?? $this->userIdByName($data['kepalaLab'] ?? null),
        ];
    }
}
