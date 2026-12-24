<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRombelRequest;
use App\Http\Requests\Admin\UpdateRombelRequest;
use App\Models\Department;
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

        Rombel::create($this->modelPayload($payload));

        notify()->success()->title('Berhasil')->message('Rombel berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateRombelRequest $request, Rombel $rombel): RedirectResponse
    {
        $payload = $this->payload($request);
        $this->ensureUnique($payload, $rombel);

        $rombel->update($this->modelPayload($payload));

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
        $name = $data['name'] ?? null;

        if (isset($data['class_mode'])) {
            $department = $departmentId !== null ? Department::query()->find($departmentId) : null;

            if ($department === null) {
                throw ValidationException::withMessages([
                    'department_id' => 'Program keahlian tidak ditemukan.',
                ]);
            }

            $gradeLabel = ['10' => 'X', '11' => 'XI', '12' => 'XII'][$gradeLevel] ?? null;

            if ($gradeLabel === null) {
                throw ValidationException::withMessages([
                    'grade_level' => 'Tingkat kelas tidak valid.',
                ]);
            }

            $parallelCode = $data['class_mode'] === 'parallel' ? ($data['parallel_code'] ?? null) : null;
            $name = trim("{$gradeLabel} {$department->code} {$parallelCode}");
        }

        if ($name === null || trim($name) === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama rombel tidak dapat dibuat dari pilihan yang diberikan.',
            ]);
        }

        return [
            'academic_year_id' => $data['academic_year_id'] ?? $this->activeAcademicYearId(),
            'department_id' => $departmentId,
            'name' => $name,
            'grade_level' => $gradeLevel,
            'class_mode' => $data['class_mode'] ?? null,
            'parallel_code' => $data['parallel_code'] ?? null,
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
        if (isset($payload['class_mode'])) {
            $sameClassGroup = Rombel::query()
                ->where('academic_year_id', $payload['academic_year_id'])
                ->where('department_id', $payload['department_id'])
                ->where('grade_level', $payload['grade_level'])
                ->when($rombel !== null, fn ($query) => $query->whereKeyNot($rombel->id));

            $conflictingClassType = $payload['class_mode'] === 'single'
                ? $sameClassGroup->exists()
                : $sameClassGroup->where('name', $this->singleClassName($payload))->exists();

            if ($conflictingClassType) {
                throw ValidationException::withMessages([
                    'name' => 'Kelas tunggal tidak dapat digabung dengan kelas paralel pada tingkat dan jurusan yang sama.',
                ]);
            }
        }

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

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function modelPayload(array $payload): array
    {
        unset($payload['class_mode'], $payload['parallel_code']);

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function singleClassName(array $payload): string
    {
        $gradeLabel = ['10' => 'X', '11' => 'XI', '12' => 'XII'][$payload['grade_level']] ?? 'X';
        $departmentCode = Department::query()->whereKey($payload['department_id'])->value('code');

        return trim("{$gradeLabel} {$departmentCode}");
    }
}
