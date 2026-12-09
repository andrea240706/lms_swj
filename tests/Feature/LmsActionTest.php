<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Rombel;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LmsActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_homeroom_teacher_can_save_attendance(): void
    {
        [$wali, $rombel] = $this->homeroomContext();
        $student = User::factory()->create(['role' => 'siswa']);
        $rombel->students()->attach($student->id, ['enrollment_status' => 'aktif']);

        $this->actingAs($wali)
            ->post(route('wali.attendance.store'), [
                'rombel_id' => $rombel->id,
                'date' => '2026-12-09',
                'records' => [
                    ['student_id' => $student->id, 'status' => 'Hadir', 'note' => 'Hadir apel pagi'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('attendances', [
            'rombel_id' => $rombel->id,
            'student_id' => $student->id,
            'status' => 'Hadir',
            'recorded_by' => $wali->id,
        ]);
    }

    public function test_homeroom_teacher_cannot_save_attendance_for_other_rombel(): void
    {
        [$wali] = $this->homeroomContext();
        $otherRombel = Rombel::factory()->create([
            'academic_year_id' => AcademicYear::factory()->create([
                'year' => '2027/2028',
                'semester' => 'Genap',
                'is_active' => false,
            ])->id,
            'department_id' => Department::factory()->create()->id,
        ]);
        $student = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($wali)
            ->post(route('wali.attendance.store'), [
                'rombel_id' => $otherRombel->id,
                'date' => '2026-12-09',
                'records' => [
                    ['student_id' => $student->id, 'status' => 'Hadir'],
                ],
            ])
            ->assertForbidden();
    }

    public function test_teacher_can_save_student_grade(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $academicYear = AcademicYear::factory()->create(['is_active' => true]);
        $rombel = Rombel::factory()->create([
            'academic_year_id' => $academicYear->id,
            'department_id' => Department::factory()->create()->id,
        ]);
        $assignment = TeachingAssignment::factory()->create([
            'academic_year_id' => $academicYear->id,
            'rombel_id' => $rombel->id,
            'subject_id' => Subject::factory()->create()->id,
            'teacher_id' => $teacher->id,
        ]);
        $student = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($teacher)
            ->post(route('guru.nilai.store'), [
                'teaching_assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'score' => 92,
                'note' => 'Sangat baik',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('student_grades', [
            'teaching_assignment_id' => $assignment->id,
            'student_id' => $student->id,
            'score' => 92,
            'predicate' => 'A',
            'graded_by' => $teacher->id,
        ]);
    }

    public function test_other_teacher_cannot_grade_assignment(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $otherTeacher = User::factory()->create(['role' => 'guru']);
        $academicYear = AcademicYear::factory()->create(['is_active' => true]);
        $rombel = Rombel::factory()->create([
            'academic_year_id' => $academicYear->id,
            'department_id' => Department::factory()->create()->id,
        ]);
        $assignment = TeachingAssignment::factory()->create([
            'academic_year_id' => $academicYear->id,
            'rombel_id' => $rombel->id,
            'subject_id' => Subject::factory()->create()->id,
            'teacher_id' => $teacher->id,
        ]);
        $student = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($otherTeacher)
            ->post(route('guru.nilai.store'), [
                'teaching_assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'score' => 80,
            ])
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Rombel}
     */
    private function homeroomContext(): array
    {
        $wali = User::factory()->create(['role' => 'wali_kelas']);
        $rombel = Rombel::factory()->create([
            'academic_year_id' => AcademicYear::factory()->create([
                'year' => '2026/2027',
                'semester' => 'Ganjil',
                'is_active' => true,
            ])->id,
            'department_id' => Department::factory()->create()->id,
            'homeroom_teacher_id' => $wali->id,
        ]);

        return [$wali, $rombel];
    }
}
