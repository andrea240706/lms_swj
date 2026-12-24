<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeachingAssignmentRequest;
use App\Http\Requests\Admin\UpdateTeachingAssignmentRequest;
use App\Models\Rombel;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TeachingAssignmentController extends Controller
{
    use ResolvesLmsEntities;

    public function store(StoreTeachingAssignmentRequest $request): RedirectResponse
    {
        $data = $this->payload($request);

        $teacherId = $data['teacher_id']
            ?? $this->userIdByName($data['guruName'] ?? $data['teacher_name'] ?? null);
        $subject = $this->resolveSubject($data);
        $academicYearId = $data['academic_year_id'] ?? $this->activeAcademicYearId();

        $rombels = $this->resolveRombels($data, $academicYearId);

        if ($teacherId === null || $subject === null || $academicYearId === null || $rombels->isEmpty()) {
            throw ValidationException::withMessages([
                'rombelList' => 'Guru, mata pelajaran, rombel, atau tahun ajaran tidak dapat ditemukan.',
            ]);
        }

        foreach ($rombels as $rombel) {
            TeachingAssignment::query()->firstOrCreate(
                [
                    'academic_year_id' => $academicYearId,
                    'rombel_id' => $rombel->id,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacherId,
                ],
                [
                    'hours_per_week' => $data['hours_per_week'] ?? $data['totalJam'] ?? $subject->hours_per_week ?? 4,
                    'room' => $data['room'] ?? $data['ruang'] ?? null,
                ]
            );
        }

        notify()->success()->title('Berhasil')->message('Plotting guru berhasil disimpan.')->send();

        return back();
    }

    public function update(UpdateTeachingAssignmentRequest $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $data = $this->payload($request);

        $academicYearId = $data['academic_year_id'] ?? $teachingAssignment->academic_year_id;
        $teacherId = $data['teacher_id']
            ?? $this->userIdByName($data['guruName'] ?? $data['teacher_name'] ?? null)
            ?? $teachingAssignment->teacher_id;
        $subject = $this->resolveSubject($data) ?? $teachingAssignment->subject;
        $rombel = isset($data['rombel_id'])
            ? Rombel::query()->find($data['rombel_id'])
            : ($this->rombelByName($data['rombel'] ?? null, $academicYearId) ?? $teachingAssignment->rombel);

        if ($rombel === null || $subject === null) {
            throw ValidationException::withMessages([
                'rombel' => 'Rombel atau mata pelajaran tidak dapat ditemukan.',
            ]);
        }

        $teachingAssignment->update([
            'academic_year_id' => $academicYearId,
            'rombel_id' => $rombel->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacherId,
            'hours_per_week' => $data['hours_per_week'] ?? $data['totalJam'] ?? $teachingAssignment->hours_per_week,
            'room' => $data['room'] ?? $data['ruang'] ?? $teachingAssignment->room,
        ]);

        notify()->success()->title('Berhasil')->message('Plotting guru berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $teachingAssignment->delete();

        notify()->success()->title('Berhasil')->message('Plotting guru berhasil dihapus.')->send();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FormRequest $request): array
    {
        return $request->validated();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveSubject(array $data): ?Subject
    {
        if (! empty($data['subject_id'])) {
            return Subject::query()->find($data['subject_id']);
        }

        return $this->subjectByName($data['mapel'] ?? $data['subject_name'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Rombel>
     */
    private function resolveRombels(array $data, ?int $academicYearId = null): Collection
    {
        if (! empty($data['rombel_ids'])) {
            return Rombel::query()
                ->whereIn('id', $data['rombel_ids'])
                ->when($academicYearId !== null, fn ($query) => $query->where('academic_year_id', $academicYearId))
                ->get();
        }

        if (! empty($data['rombel_id'])) {
            $rombel = Rombel::query()
                ->when($academicYearId !== null, fn ($query) => $query->where('academic_year_id', $academicYearId))
                ->find($data['rombel_id']);

            return collect($rombel ? [$rombel] : []);
        }

        $names = $data['rombelList'] ?? array_filter([$data['rombel'] ?? null]);

        return collect($names)
            ->map(fn (string $name) => $this->rombelByName($name, $academicYearId))
            ->filter()
            ->values();
    }
}
