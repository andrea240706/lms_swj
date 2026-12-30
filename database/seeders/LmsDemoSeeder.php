<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\CounselingLog;
use App\Models\Department;
use App\Models\Rombel;
use App\Models\Schedule;
use App\Models\StudentGrade;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\TeacherJournal;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LmsDemoSeeder extends Seeder
{
    /**
     * Seed data demo LMS untuk rombel TBSM.
     */
    public function run(): void
    {
        $activeYear = AcademicYear::query()->where('is_active', true)->first()
            ?? AcademicYear::query()->first();

        if (! $activeYear) {
            return;
        }

        $wali = User::query()->where('email', 'wali@smk.sch.id')->first();
        $guru = User::query()->where('email', 'guru@smk.sch.id')->first();
        $defaultStudent = User::query()->where('email', 'siswa@smk.sch.id')->first();

        if (! $wali || ! $guru || ! $defaultStudent) {
            return;
        }

        $department = Department::query()->firstOrCreate(
            ['code' => 'TBSM'],
            [
                'name' => 'Teknik & Bisnis Sepeda Motor',
                'description' => 'Program keahlian teknik otomotif perawatan dan bisnis sepeda motor roda dua.',
            ]
        );

        $rombel = Rombel::query()->updateOrCreate(
            ['academic_year_id' => $activeYear->id, 'name' => 'X TBSM A'],
            [
                'department_id' => $department->id,
                'grade_level' => '10',
                'homeroom_teacher_id' => $wali->id,
                'capacity' => 36,
            ]
        );

        $rombel->students()->syncWithoutDetaching([
            $defaultStudent->id => ['enrollment_status' => 'active'],
        ]);

        $students = User::query()
            ->whereIn('role', ['siswa', 'student'])
            ->whereKeyNot($defaultStudent->id)
            ->get();

        foreach ($students as $student) {
            $rombel->students()->syncWithoutDetaching([
                $student->id => ['enrollment_status' => 'active'],
            ]);
        }

        $pmsm = Subject::query()->updateOrCreate(
            ['code' => 'PMSM'],
            [
                'name' => 'Pemeliharaan Mesin Sepeda Motor',
                'category' => 'Kejuruan Produktif',
                'department_id' => $department->id,
                'target_grade' => '10',
                'hours_per_week' => 6,
                'kkm' => 75,
            ]
        );

        $bin = Subject::query()->updateOrCreate(
            ['code' => 'BIN'],
            [
                'name' => 'Bahasa Indonesia',
                'category' => 'Muatan Umum',
                'department_id' => null,
                'target_grade' => 'all',
                'hours_per_week' => 4,
                'kkm' => 75,
            ]
        );

        $assignments = [
            $pmsm->code => TeachingAssignment::query()->updateOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'rombel_id' => $rombel->id,
                    'subject_id' => $pmsm->id,
                ],
                [
                    'teacher_id' => $guru->id,
                    'hours_per_week' => 6,
                    'room' => 'Bengkel TBSM 1',
                ]
            ),
            $bin->code => TeachingAssignment::query()->updateOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'rombel_id' => $rombel->id,
                    'subject_id' => $bin->id,
                ],
                [
                    'teacher_id' => $guru->id,
                    'hours_per_week' => 4,
                    'room' => 'Ruang Teori 1',
                ]
            ),
        ];

        $schedules = [
            $pmsm->code => ['day' => 'Senin', 'time_slot' => 'Jam 1 - 3 (07:15 - 09:30)', 'start_time' => '07:15:00', 'end_time' => '09:30:00', 'room' => 'Bengkel TBSM 1'],
            $bin->code => ['day' => 'Senin', 'time_slot' => 'Jam 7 - 8 (12:45 - 14:15)', 'start_time' => '12:45:00', 'end_time' => '14:15:00', 'room' => 'Ruang Teori 1'],
        ];

        foreach ($assignments as $code => $assignment) {
            $slot = $schedules[$code];

            Schedule::query()->updateOrCreate(
                [
                    'teaching_assignment_id' => $assignment->id,
                    'day' => $slot['day'],
                    'time_slot' => $slot['time_slot'],
                ],
                [
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'room' => $slot['room'],
                    'status' => 'Terjadwal',
                ]
            );
        }

        $rombelStudents = $rombel->students()->get();

        foreach ($rombelStudents as $student) {
            StudentProfile::query()->updateOrCreate(
                ['user_id' => $student->id],
                [
                    'gender' => $student->id === $defaultStudent->id ? 'P' : null,
                    'parent_name' => $student->id === $defaultStudent->id ? 'Bapak Putri' : null,
                    'parent_relation' => 'Ayah Kandung',
                    'parent_phone' => $student->id === $defaultStudent->id ? '081234567890' : null,
                    'address' => $student->id === $defaultStudent->id ? 'Jl. Pendidikan No. 10, Bandung' : null,
                    'document_status' => 'Lengkap',
                ]
            );
        }

        $attendanceStatuses = ['Hadir', 'Hadir', 'Terlambat', 'Sakit', 'Hadir'];
        $attendanceNotes = ['Hadir apel pagi', 'Hadir tepat waktu', 'Terlambat 10 menit', 'Sakit dengan surat', 'Hadir apel pagi'];
        $attendanceDates = $this->recentWeekdays(5);

        foreach ($rombelStudents as $studentIndex => $student) {
            foreach ($attendanceDates as $dateIndex => $date) {
                Attendance::query()->updateOrCreate(
                    [
                        'rombel_id' => $rombel->id,
                        'student_id' => $student->id,
                        'date' => $date,
                    ],
                    [
                        'status' => $attendanceStatuses[($studentIndex + $dateIndex) % count($attendanceStatuses)],
                        'note' => $attendanceNotes[($studentIndex + $dateIndex) % count($attendanceNotes)],
                        'recorded_by' => $wali->id,
                    ]
                );
            }
        }

        foreach ($rombelStudents as $studentIndex => $student) {
            foreach (array_values($assignments) as $assignmentIndex => $assignment) {
                $score = 84 + (($studentIndex + $assignmentIndex) % 12);

                StudentGrade::query()->updateOrCreate(
                    [
                        'teaching_assignment_id' => $assignment->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'score' => $score,
                        'predicate' => $this->predicateFor($score),
                        'note' => 'Nilai demo seeder',
                        'graded_by' => $guru->id,
                    ]
                );
            }
        }

        $counselingStudent = $rombelStudents->first();

        if ($counselingStudent) {
            CounselingLog::query()->firstOrCreate(
                [
                    'student_id' => $counselingStudent->id,
                    'date' => $attendanceDates[0],
                    'type' => 'Akademik',
                ],
                [
                    'rombel_id' => $rombel->id,
                    'note' => 'Pendampingan adaptasi pembelajaran di rombel TBSM.',
                    'action' => 'Diberikan jadwal belajar tambahan dan pemantauan mingguan.',
                    'recorded_by' => $wali->id,
                ]
            );
        }

        foreach ($assignments as $assignment) {
            TeacherJournal::query()->updateOrCreate(
                [
                    'teacher_id' => $guru->id,
                    'teaching_assignment_id' => $assignment->id,
                    'date' => $attendanceDates[1],
                ],
                [
                    'topic' => 'Pembelajaran '.$assignment->subject?->name,
                    'journal_status' => 'Tertib Terisi',
                    'module_status' => 'Lengkap',
                    'evaluation' => 'Baik',
                    'recorded_by' => $guru->id,
                ]
            );
        }
    }

    /**
     * @return array<int, string>
     */
    private function recentWeekdays(int $count): array
    {
        $dates = [];
        $cursor = Carbon::today();

        while (count($dates) < $count) {
            if ($cursor->isWeekday()) {
                $dates[] = $cursor->toDateString();
            }

            $cursor = $cursor->subDay();
        }

        return $dates;
    }

    private function predicateFor(int $score): string
    {
        return match (true) {
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            $score >= 60 => 'D',
            default => 'E',
        };
    }
}
