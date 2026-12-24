<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Models\Schedule;
use App\Models\TeachingAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    use ResolvesLmsEntities;

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        Schedule::create($this->payload($request));

        notify()->success()->title('Berhasil')->message('Jadwal pelajaran berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $schedule->update($this->payload($request, $schedule));

        notify()->success()->title('Berhasil')->message('Jadwal pelajaran berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        $schedule->delete();

        notify()->success()->title('Berhasil')->message('Jadwal pelajaran berhasil dihapus.')->send();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FormRequest $request, ?Schedule $schedule = null): array
    {
        $data = $request->validated();

        $assignment = $this->resolveAssignment($data);
        $day = $data['day'] ?? $data['hari'] ?? 'Senin';
        $timeSlot = $data['time_slot'] ?? $data['jamKe'] ?? 'Jam 1 - 3 (07:15 - 09:30)';
        [$start, $end] = $this->parseSlot($timeSlot, $data['start_time'] ?? null, $data['end_time'] ?? null);

        $exists = Schedule::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('day', $day)
            ->where('time_slot', $timeSlot)
            ->when($schedule !== null, fn ($query) => $query->whereKeyNot($schedule->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'jadwal' => 'Jadwal untuk kelas dan jam ini sudah ada.',
            ]);
        }

        return [
            'teaching_assignment_id' => $assignment->id,
            'day' => $day,
            'time_slot' => $timeSlot,
            'start_time' => $start,
            'end_time' => $end,
            'room' => $data['room'] ?? $data['ruang'] ?? $assignment->room,
            'status' => ($data['status'] ?? 'Aktif') === 'Terjadwal' ? 'Aktif' : ($data['status'] ?? 'Aktif'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveAssignment(array $data): TeachingAssignment
    {
        if (! empty($data['teaching_assignment_id'])) {
            return TeachingAssignment::query()->findOrFail($data['teaching_assignment_id']);
        }

        $academicYearId = $data['academic_year_id'] ?? $this->activeAcademicYearId();
        $rombel = $this->rombelByName($data['rombel'] ?? null, $academicYearId);
        $subject = $this->subjectByName($data['mapel'] ?? $data['subject'] ?? null);
        $teacherId = $this->userIdByName($data['guru'] ?? $data['teacher'] ?? null);

        if ($rombel === null || $subject === null || $teacherId === null || $academicYearId === null) {
            throw ValidationException::withMessages([
                'rombel' => 'Rombel, mata pelajaran, guru, atau tahun ajaran tidak dapat ditemukan.',
            ]);
        }

        return TeachingAssignment::query()->firstOrCreate(
            [
                'academic_year_id' => $academicYearId,
                'rombel_id' => $rombel->id,
                'subject_id' => $subject->id,
                'teacher_id' => $teacherId,
            ],
            [
                'hours_per_week' => $subject->hours_per_week ?? 4,
                'room' => $data['ruang'] ?? null,
            ]
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseSlot(string $slot, ?string $start, ?string $end): array
    {
        if ($start && $end) {
            return [$start, $end];
        }

        if (preg_match('/(\d{2}:\d{2})\s*-\s*(\d{2}:\d{2})/', $slot, $matches)) {
            return [$matches[1], $matches[2]];
        }

        return [$start ?: '07:15', $end ?: '09:30'];
    }
}
