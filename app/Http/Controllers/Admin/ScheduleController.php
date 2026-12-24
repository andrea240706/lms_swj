<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CloneScheduleRequest;
use App\Http\Requests\Admin\StoreScheduleRequest;
use App\Http\Requests\Admin\UpdateScheduleRequest;
use App\Models\Rombel;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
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

    public function clone(CloneScheduleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $academicYearId = $data['academic_year_id'] ?? $this->activeAcademicYearId();

        if ($academicYearId === null) {
            throw ValidationException::withMessages([
                'jadwal' => 'Tahun ajaran aktif belum ditetapkan.',
            ]);
        }

        $fromRombel = Rombel::query()
            ->where('academic_year_id', $academicYearId)
            ->find($data['from_rombel_id']);
        $toRombel = Rombel::query()
            ->where('academic_year_id', $academicYearId)
            ->find($data['to_rombel_id']);

        if ($fromRombel === null || $toRombel === null) {
            throw ValidationException::withMessages([
                'jadwal' => 'Rombel sumber atau tujuan tidak ditemukan pada tahun ajaran aktif.',
            ]);
        }

        $sourceSchedules = Schedule::query()
            ->whereHas('teachingAssignment', fn ($query) => $query
                ->where('academic_year_id', $academicYearId)
                ->where('rombel_id', $fromRombel->id))
            ->with('teachingAssignment.subject')
            ->get();

        if ($sourceSchedules->isEmpty()) {
            throw ValidationException::withMessages([
                'jadwal' => "Rombel sumber [{$fromRombel->name}] belum memiliki jadwal untuk disalin.",
            ]);
        }

        $missingSubjects = $sourceSchedules
            ->map(fn (Schedule $schedule) => $schedule->teachingAssignment?->subject)
            ->filter()
            ->reject(fn (Subject $subject) => TeachingAssignment::query()
                ->where('academic_year_id', $academicYearId)
                ->where('rombel_id', $toRombel->id)
                ->where('subject_id', $subject->id)
                ->exists())
            ->unique('id')
            ->pluck('name')
            ->values();

        if ($missingSubjects->isNotEmpty()) {
            throw ValidationException::withMessages([
                'jadwal' => "Lengkapi plotting guru di [{$toRombel->name}] untuk mapel: {$missingSubjects->implode(', ')}.",
            ]);
        }

        $replacedIds = Schedule::query()
            ->whereHas('teachingAssignment', fn ($query) => $query
                ->where('academic_year_id', $academicYearId)
                ->where('rombel_id', $toRombel->id))
            ->pluck('id');

        $rows = [];

        foreach ($sourceSchedules as $sourceSchedule) {
            $sourceAssignment = $sourceSchedule->teachingAssignment;
            $targetAssignment = TeachingAssignment::query()
                ->with('teacher')
                ->where('academic_year_id', $academicYearId)
                ->where('rombel_id', $toRombel->id)
                ->where('subject_id', $sourceAssignment->subject_id)
                ->orderBy('id')
                ->firstOrFail();

            $teacherConflict = Schedule::query()
                ->where('day', $sourceSchedule->day)
                ->where('time_slot', $sourceSchedule->time_slot)
                ->whereNotIn('id', $replacedIds)
                ->whereHas('teachingAssignment', fn ($query) => $query
                    ->where('academic_year_id', $academicYearId)
                    ->where('teacher_id', $targetAssignment->teacher_id))
                ->exists();

            if ($teacherConflict) {
                $teacherName = $targetAssignment->teacher?->name ?? 'Guru tujuan';
                $subjectName = $sourceAssignment->subject?->name ?? 'Mapel';

                throw ValidationException::withMessages([
                    'jadwal' => "Guru [{$teacherName}] sudah mengajar pada {$sourceSchedule->day} {$sourceSchedule->time_slot} sehingga salinan {$subjectName} bentrok.",
                ]);
            }

            $room = $targetAssignment->room ?: $sourceSchedule->room;

            if ($room !== null && $room !== '') {
                $roomConflict = Schedule::query()
                    ->where('day', $sourceSchedule->day)
                    ->where('time_slot', $sourceSchedule->time_slot)
                    ->where('room', $room)
                    ->whereNotIn('id', $replacedIds)
                    ->whereHas('teachingAssignment', fn ($query) => $query
                        ->where('academic_year_id', $academicYearId))
                    ->exists();

                if ($roomConflict) {
                    throw ValidationException::withMessages([
                        'jadwal' => "Ruang [{$room}] sudah terpakai pada {$sourceSchedule->day} {$sourceSchedule->time_slot}.",
                    ]);
                }
            }

            $rows[] = [
                'teaching_assignment_id' => $targetAssignment->id,
                'day' => $sourceSchedule->day,
                'time_slot' => $sourceSchedule->time_slot,
                'start_time' => $sourceSchedule->start_time,
                'end_time' => $sourceSchedule->end_time,
                'room' => $room,
                'status' => $sourceSchedule->status,
            ];
        }

        DB::transaction(function () use ($replacedIds, $rows): void {
            Schedule::query()->whereKey($replacedIds)->delete();

            foreach ($rows as $row) {
                Schedule::create($row);
            }
        });

        notify()->success()->title('Berhasil')->message("Jadwal [{$toRombel->name}] berhasil disalin dari [{$fromRombel->name}].")->send();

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
        $rombel = ! empty($data['rombel_id'])
            ? Rombel::query()
                ->when($academicYearId !== null, fn ($query) => $query->where('academic_year_id', $academicYearId))
                ->find($data['rombel_id'])
            : $this->rombelByName($data['rombel'] ?? null, $academicYearId);
        $subject = ! empty($data['subject_id'])
            ? Subject::query()->find($data['subject_id'])
            : $this->subjectByName($data['mapel'] ?? $data['subject'] ?? null);
        $teacherId = $data['teacher_id'] ?? $this->userIdByName($data['guru'] ?? $data['teacher'] ?? null);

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
