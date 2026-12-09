<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRombelRequest;
use App\Http\Requests\Admin\UpdateRombelRequest;
use App\Models\Rombel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class RombelController extends Controller
{
    use ResolvesLmsEntities;

    public function store(StoreRombelRequest $request): RedirectResponse
    {
        $payload = $this->payload($request);
        $this->ensureUnique($payload);

        Rombel::create($payload);

        notify()->success()->title('Berhasil')->message('Rombel berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateRombelRequest $request, Rombel $rombel): RedirectResponse
    {
        $payload = $this->payload($request);
        $this->ensureUnique($payload, $rombel);

        $rombel->update($payload);

        notify()->success()->title('Berhasil')->message('Rombel berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(Rombel $rombel): RedirectResponse
    {
        $rombel->delete();

        notify()->success()->title('Berhasil')->message('Rombel berhasil dihapus.')->send();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FormRequest $request): array
    {
        $data = $request->validated();

        $departmentId = $data['department_id']
            ?? $this->departmentIdByCode($data['jurusan'] ?? null);

        $gradeLevel = $data['grade_level']
            ?? (isset($data['tingkat']) ? $this->gradeLevelFrom($data['tingkat']) : '10');

        return [
            'academic_year_id' => $data['academic_year_id'] ?? $this->activeAcademicYearId(),
            'department_id' => $departmentId,
            'name' => $data['name'],
            'grade_level' => $gradeLevel,
            'homeroom_teacher_id' => $data['homeroom_teacher_id']
                ?? $this->userIdByName($data['wali'] ?? null),
            'room' => $data['room'] ?? $data['ruang'] ?? null,
            'capacity' => $data['capacity'] ?? $data['kapasitas'] ?? 36,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function ensureUnique(array $payload, ?Rombel $rombel = null): void
    {
        $exists = Rombel::query()
            ->where('academic_year_id', $payload['academic_year_id'])
            ->where('name', $payload['name'])
            ->when($rombel !== null, fn ($query) => $query->whereKeyNot($rombel->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'Nama rombel sudah terdaftar pada tahun ajaran ini.',
            ]);
        }
    }
}
