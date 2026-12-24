<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Rombel;
use App\Models\Schedule;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminLmsCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_academic_master_data(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.academic-years.store'), [
            'tahun' => '2030/2031',
            'semester' => 'Ganjil',
            'status' => 'Aktif',
            'mulai' => '15 Juli 2030',
            'selesai' => '20 Desember 2030',
            'totalHariEfektif' => 108,
        ])->assertSessionHasNoErrors();

        $academicYear = AcademicYear::query()->where('year', '2030/2031')->first();
        $this->assertNotNull($academicYear);
        $this->assertTrue($academicYear->is_active);
        $this->assertSame('2030-07-15', $academicYear->start_date->toDateString());

        $this->post(route('admin.departments.store'), [
            'code' => 'RPL',
            'name' => 'Rekayasa Perangkat Lunak',
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.subjects.store'), [
            'code' => 'PWPB',
            'name' => 'Pemrograman Web',
            'kategori' => 'Kejuruan Produktif',
            'rombelTingkat' => 'Kelas X',
            'jamPerMinggu' => 6,
            'kkm' => 75,
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.rombels.store'), [
            'name' => 'X RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => 'Kelas X',
            'kapasitas' => 36,
            'ruang' => 'Lab RPL 1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('subjects', ['code' => 'PWPB', 'target_grade' => '10']);
        $this->assertDatabaseHas('rombels', ['name' => 'X RPL 1', 'grade_level' => '10']);
    }

    public function test_admin_can_generate_single_and_parallel_rombel_names_from_structured_choices(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create(['is_active' => true]);
        $department = Department::factory()->create(['code' => 'PBS']);
        $this->actingAs($admin);

        $this->post(route('admin.rombels.store'), [
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
            'jurusan' => $department->code,
            'grade_level' => '10',
            'class_mode' => 'single',
            'kapasitas' => 36,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('rombels', [
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
            'name' => 'X PBS',
            'grade_level' => '10',
        ]);

        $parallelPayload = [
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
            'jurusan' => $department->code,
            'grade_level' => '11',
            'class_mode' => 'parallel',
            'parallel_code' => 'B',
            'kapasitas' => 36,
        ];

        $this->post(route('admin.rombels.store'), [
            ...$parallelPayload,
            'grade_level' => '10',
        ])->assertSessionHasErrors('name');
        $this->post(route('admin.rombels.store'), $parallelPayload)->assertSessionHasNoErrors();
        $this->post(route('admin.rombels.store'), $parallelPayload)->assertSessionHasErrors('name');

        $this->assertDatabaseHas('rombels', [
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
            'name' => 'XI PBS B',
            'grade_level' => '11',
        ]);
    }

    public function test_admin_can_create_schedule_and_teaching_assignment(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create(['role' => 'guru', 'name' => 'Budi Santoso']);

        $this->actingAs($admin);

        $this->post(route('admin.academic-years.store'), [
            'tahun' => '2030/2031',
            'semester' => 'Ganjil',
            'status' => 'Aktif',
            'mulai' => '2030-07-15',
            'selesai' => '2030-12-20',
            'totalHariEfektif' => 108,
        ]);

        $this->post(route('admin.departments.store'), ['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak']);
        $this->post(route('admin.subjects.store'), [
            'code' => 'PWPB',
            'name' => 'Pemrograman Web',
            'kategori' => 'Kejuruan Produktif',
            'jamPerMinggu' => 6,
            'kkm' => 75,
        ]);
        $this->post(route('admin.rombels.store'), [
            'name' => 'X RPL 1',
            'jurusan' => 'RPL',
            'tingkat' => 'Kelas X',
            'kapasitas' => 36,
        ]);

        $this->post(route('admin.schedules.store'), [
            'hari' => 'Senin',
            'jamKe' => 'Jam 1 - 3 (07:15 - 09:30)',
            'rombel' => 'X RPL 1',
            'mapel' => 'Pemrograman Web',
            'guru' => 'Budi Santoso',
            'ruang' => 'Lab RPL 1',
            'status' => 'Terjadwal',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('teaching_assignments', ['teacher_id' => $teacher->id]);
        $this->assertDatabaseHas('schedules', [
            'day' => 'Senin',
            'start_time' => '07:15',
            'end_time' => '09:30',
            'status' => 'Aktif',
        ]);
    }

    public function test_admin_can_enroll_student_into_rombel_with_capacity_guard(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create(['is_active' => true]);
        $department = Department::factory()->create();
        $rombel = Rombel::factory()->create([
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
            'capacity' => 1,
        ]);

        $this->actingAs($admin);

        $this->post(route('admin.users.store'), [
            'name' => 'Siswa Satu',
            'username' => '1001',
            'email' => 'siswa1@example.com',
            'role' => 'siswa',
            'is_active' => true,
            'rombel_id' => $rombel->id,
        ])->assertSessionHasNoErrors();

        $student = User::query()->where('email', 'siswa1@example.com')->firstOrFail();

        $this->assertDatabaseHas('rombel_students', [
            'rombel_id' => $rombel->id,
            'student_id' => $student->id,
            'enrollment_status' => 'active',
        ]);

        $this->post(route('admin.users.store'), [
            'name' => 'Siswa Dua',
            'username' => '1002',
            'email' => 'siswa2@example.com',
            'role' => 'siswa',
            'is_active' => true,
            'rombel_id' => $rombel->id,
        ])->assertSessionHasErrors('rombel_id');

        $this->assertDatabaseMissing('users', ['email' => 'siswa2@example.com']);

        $otherRombel = Rombel::factory()->create([
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
            'capacity' => 5,
        ]);

        $this->patch(route('admin.users.update', $student), [
            'name' => $student->name,
            'username' => $student->username,
            'email' => $student->email,
            'role' => 'siswa',
            'is_active' => true,
            'rombel_id' => $otherRombel->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('rombel_students', [
            'rombel_id' => $rombel->id,
            'student_id' => $student->id,
        ]);
        $this->assertDatabaseHas('rombel_students', [
            'rombel_id' => $otherRombel->id,
            'student_id' => $student->id,
        ]);
    }

    public function test_admin_cannot_create_a_separate_homeroom_teacher_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Guru Wali',
                'username' => 'guru-wali-1',
                'email' => 'guru-wali@example.com',
                'role' => 'wali',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'guru-wali@example.com']);
    }

    public function test_admin_can_assign_teacher_rombel_and_schedule_using_ids(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create(['role' => 'guru', 'name' => 'Guru Id']);
        $year = AcademicYear::factory()->create(['is_active' => true]);
        $department = Department::factory()->create();
        $rombel = Rombel::factory()->create([
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
        ]);
        $subject = Subject::factory()->create(['name' => 'Mapel Id', 'hours_per_week' => 4]);

        $this->actingAs($admin);

        $this->post(route('admin.teaching-assignments.store'), [
            'academic_year_id' => $year->id,
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'rombel_ids' => [$rombel->id],
            'hours_per_week' => 4,
            'room' => 'Lab 1',
        ])->assertSessionHasNoErrors();

        $assignment = TeachingAssignment::query()
            ->where('teacher_id', $teacher->id)
            ->where('rombel_id', $rombel->id)
            ->where('subject_id', $subject->id)
            ->first();
        $this->assertNotNull($assignment);

        $this->post(route('admin.schedules.store'), [
            'academic_year_id' => $year->id,
            'rombel_id' => $rombel->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'hari' => 'Selasa',
            'jamKe' => 'Jam 1 - 3 (07:15 - 09:30)',
            'ruang' => 'Lab 1',
            'status' => 'Terjadwal',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schedules', [
            'teaching_assignment_id' => $assignment->id,
            'day' => 'Selasa',
            'time_slot' => 'Jam 1 - 3 (07:15 - 09:30)',
        ]);

        $this->patch(route('admin.homeroom.update'), [
            'rombel_id' => $rombel->id,
            'homeroom_teacher_id' => $teacher->id,
            'ruang' => 'Ruang Baru',
        ])->assertSessionHasNoErrors();

        $rombel->refresh();
        $this->assertSame($teacher->id, $rombel->homeroom_teacher_id);
        $this->assertSame('Ruang Baru', $rombel->room);
    }

    public function test_admin_can_clone_schedule_to_another_rombel(): void
    {
        $admin = User::factory()->admin()->create();
        $sourceTeacher = User::factory()->create(['role' => 'guru']);
        $targetTeacher = User::factory()->create(['role' => 'guru']);
        $year = AcademicYear::factory()->create(['is_active' => true]);
        $department = Department::factory()->create();
        $sourceRombel = Rombel::factory()->create([
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
        ]);
        $targetRombel = Rombel::factory()->create([
            'academic_year_id' => $year->id,
            'department_id' => $department->id,
        ]);
        $subject = Subject::factory()->create(['hours_per_week' => 4]);

        $sourceAssignment = TeachingAssignment::factory()->create([
            'academic_year_id' => $year->id,
            'rombel_id' => $sourceRombel->id,
            'subject_id' => $subject->id,
            'teacher_id' => $sourceTeacher->id,
            'room' => 'Lab 1',
        ]);
        $targetAssignment = TeachingAssignment::factory()->create([
            'academic_year_id' => $year->id,
            'rombel_id' => $targetRombel->id,
            'subject_id' => $subject->id,
            'teacher_id' => $targetTeacher->id,
            'room' => 'Lab 2',
        ]);
        Schedule::create([
            'teaching_assignment_id' => $sourceAssignment->id,
            'day' => 'Senin',
            'time_slot' => 'Jam 1 - 3 (07:15 - 09:30)',
            'start_time' => '07:15',
            'end_time' => '09:30',
            'room' => 'Lab 1',
            'status' => 'Aktif',
        ]);

        $this->actingAs($admin)->post(route('admin.schedules.clone'), [
            'academic_year_id' => $year->id,
            'from_rombel_id' => $sourceRombel->id,
            'to_rombel_id' => $targetRombel->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('schedules', [
            'teaching_assignment_id' => $targetAssignment->id,
            'day' => 'Senin',
            'time_slot' => 'Jam 1 - 3 (07:15 - 09:30)',
            'room' => 'Lab 2',
        ]);
    }

    public function test_dashboard_receives_lms_data_prop(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('lmsData')
                ->has('lmsData.users')
                ->has('lmsData.rombels')
                ->has('lmsData.teaching_assignments')
            );
    }
}
