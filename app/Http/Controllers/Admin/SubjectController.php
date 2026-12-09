<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubjectRequest;
use App\Http\Requests\Admin\UpdateSubjectRequest;
use App\Models\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;

class SubjectController extends Controller
{
    use ResolvesLmsEntities;

    public function store(StoreSubjectRequest $request): RedirectResponse
    {
        Subject::create($this->payload($request));

        notify()->success()->title('Berhasil')->message('Mata pelajaran berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($this->payload($request));

        notify()->success()->title('Berhasil')->message('Mata pelajaran berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $subject->delete();

        notify()->success()->title('Berhasil')->message('Mata pelajaran berhasil dihapus.')->send();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FormRequest $request): array
    {
        $data = $request->validated();

        $category = $data['category'] ?? $data['kategori'] ?? 'Kejuruan Produktif';
        $category = in_array($category, ['Produktif'], true) ? 'Kejuruan Produktif' : $category;
        $category = in_array($category, ['Umum'], true) ? 'Muatan Umum' : $category;

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'category' => $category,
            'department_id' => $data['department_id']
                ?? $this->departmentIdByCode($data['jurusan'] ?? null),
            'target_grade' => $data['target_grade']
                ?? $this->targetGradeFrom($data['rombelTingkat'] ?? null),
            'hours_per_week' => $data['hours_per_week'] ?? $data['jamPerMinggu'] ?? 4,
            'kkm' => $data['kkm'] ?? 75,
        ];
    }
}
