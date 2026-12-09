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
use App\Models\SystemSetting;
use App\Models\TeacherJournal;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class LmsDemoSeeder extends Seeder
{
    /**
     * Seed data demo LMS (profil siswa, presensi, nilai, konseling,
     * jurnal guru, pengaturan sistem) beserta rombel DKV.
     */
    public function run(): void
    {
        $activeYear = AcademicYear::query()->where('is_active', true)->first()
            ?? AcademicYear::query()->first();

        if (! $activeYear) {
            return;
        }

        $wali = User::query()->where('email', 'wali.xdkv1@smk.sch.id')->first();
        $guru = User::query()->where('email', 'guru@smk.sch.id')->first();
        $defaultStudent = User::query()->where('email', 'siswa@smk.sch.id')->first();

        if (! $wali || ! $guru || ! $defaultStudent) {
            return;
        }

        $department = Department::query()->firstOrCreate(
            ['code' => 'DKV'],
            [
                'name' => 'Desain Komunikasi Visual',
                'description' => 'Program keahlian desain grafis, fotografi, dan produksi media kreatif.',
            ]
        );

        $rombel = Rombel::query()->updateOrCreate(
            ['academic_year_id' => $activeYear->id, 'name' => 'X DKV 1'],
            [
                'department_id' => $department->id,
                'grade_level' => '10',
                'homeroom_teacher_id' => $wali->id,
                'room' => 'Studio DKV 1',
                'capacity' => 36,
            ]
        );

        $defaultStudent->rombels()->sync([
            $rombel->id => ['enrollment_status' => 'aktif'],
        ]);

        $students = User::query()
            ->whereIn('role', ['siswa', 'student'])
            ->whereKeyNot($defaultStudent->id)
            ->get();

        foreach ($students as $student) {
            $rombel->students()->syncWithoutDetaching([
                $student->id => ['enrollment_status' => 'aktif'],
            ]);
        }

        $ddkv = Subject::query()->firstOrCreate(
            ['code' => 'DDKV'],
            [
                'name' => 'Dasar-Dasar Desain Komunikasi Visual',
                'category' => 'Kejuruan Produktif',
                'department_id' => $department->id,
                'target_grade' => '10',
                'hours_per_week' => 6,
                'kkm' => 75,
            ]
        );

        $fotografi = Subject::query()->firstOrCreate(
            ['code' => 'FTO'],
            [
                'name' => 'Fotografi',
                'category' => 'Kejuruan Produktif',
                'department_id' => $department->id,
                'target_grade' => '10',
                'hours_per_week' => 4,
                'kkm' => 78,
            ]
        );

        $assignments = [
            $ddkv->code => TeachingAssignment::query()->firstOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'rombel_id' => $rombel->id,
                    'subject_id' => $ddkv->id,
                    'teacher_id' => $guru->id,
                ],
                ['hours_per_week' => 6, 'room' => 'Studio DKV 1']
            ),
            $fotografi->code => TeachingAssignment::query()->firstOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'rombel_id' => $rombel->id,
                    'subject_id' => $fotografi->id,
                    'teacher_id' => $guru->id,
                ],
                ['hours_per_week' => 4, 'room' => 'Studio DKV 1']
            ),
        ];

        $schedules = [
            $ddkv->code => ['day' => 'Selasa', 'time_slot' => 'Jam 1 - 3 (07:15 - 09:30)', 'start_time' => '07:15:00', 'end_time' => '09:30:00'],
            $fotografi->code => ['day' => 'Kamis', 'time_slot' => 'Jam 4 - 5 (09:45 - 11:15)', 'start_time' => '09:45:00', 'end_time' => '11:15:00'],
        ];

        foreach ($assignments as $code => $assignment) {
            $slot = $schedules[$code];

            Schedule::query()->firstOrCreate(
                [
                    'teaching_assignment_id' => $assignment->id,
                    'day' => $slot['day'],
                    'time_slot' => $slot['time_slot'],
                ],
                [
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'room' => 'Studio DKV 1',
                    'status' => 'Aktif',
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
                    'note' => 'Pendampingan adaptasi pembelajaran di rombel DKV.',
                    'action' => 'Diberikan jadwal belajar tambahan dan pemantauan mingguan.',
                    'recorded_by' => $wali->id,
                ]
            );
        }

        foreach ($assignments as $assignment) {
            TeacherJournal::query()->firstOrCreate(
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

        $settings = [
            ['key' => 'max_upload_mb', 'value' => '25', 'group' => 'berkas'],
            ['key' => 'session_timeout_minutes', 'value' => '60', 'group' => 'umum'],
            ['key' => 'maintenance_mode', 'value' => '0', 'group' => 'umum'],
            ['key' => 'server_timezone', 'value' => 'Asia/Jakarta (WIB)', 'group' => 'umum'],
            ['key' => 'school_name', 'value' => 'SMK SWJ', 'group' => 'umum'],
        ];

        foreach ($settings as $setting) {
            SystemSetting::put($setting['key'], $setting['value'], $setting['group']);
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
