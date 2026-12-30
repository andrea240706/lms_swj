<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\CounselingLog;
use App\Models\Department;
use App\Models\Material;
use App\Models\Meeting;
use App\Models\Rombel;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\TeacherJournal;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleAccessAndDataScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_escalate_role_and_only_receives_own_scoped_lms_data(): void
    {
        $context = $this->createLmsContext();
        $student = $context['student_a'];

        $response = $this->actingAs($student)
            ->get(route('dashboard', ['role' => 'admin', 'user' => $context['student_b']->id]));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('initialRole', 'siswa')
                ->has('roles', 1)
                ->has('roles.siswa')
                ->where('lmsData.meta.role', 'siswa')
                ->where('lmsData.meta.context_user_id', $student->id)
                ->has('lmsData.users', 1)
                ->where('lmsData.users.0.id', $student->id)
                ->has('lmsData.rombels', 1)
                ->where('lmsData.rombels.0.id', $context['rombel_a']->id)
                ->has('lmsData.teaching_assignments', 1)
                ->where('lmsData.teaching_assignments.0.id', $context['teaching_assignment_a']->id)
                ->has('lmsData.materials', 1)
                ->where('lmsData.materials.0.id', $context['material_published']->id)
                ->has('materials', 1)
                ->where('materials.0.id', $context['material_published']->id)
                ->has('lmsData.assignments', 1)
                ->where('lmsData.assignments.0.id', $context['assignment_a']->id)
                ->has('lmsData.assignments.0.submissions', 1)
                ->where('lmsData.assignments.0.submissions.0.student_id', $student->id)
                ->has('meetingAssignments', 1)
                ->has('meetingAssignments.0.submissions', 0)
                ->where('meetingAssignments.0.user_submission.student_id', $student->id)
                ->has('lmsData.counseling_logs', 0)
                ->has('lmsData.teacher_journals', 0)
                ->where('lmsData.context_user.parent_phone', null)
            );

        $this->actingAs($student)
            ->post(route('guru.materi.store'), [
                'meeting_id' => $context['meeting_a']->id,
                'title' => 'Tidak boleh',
                'mapel_key' => 'TBSM-PMSM',
                'meeting_number' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('wali.attendance.store'), [
                'rombel_id' => $context['rombel_a']->id,
                'date' => '2026-12-10',
                'records' => [
                    ['student_id' => $student->id, 'status' => 'Hadir'],
                ],
            ])
            ->assertForbidden();
    }

    public function test_homeroom_teacher_is_scoped_to_homeroom_in_wali_role(): void
    {
        $context = $this->createLmsContext();
        $homeroom = User::factory()->create(['role' => 'guru']);
        $context['rombel_a']->update(['homeroom_teacher_id' => $homeroom->id]);

        $response = $this->actingAs($homeroom)->get(route('dashboard'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialRole', 'wali_kelas')
                ->has('roles', 2)
                ->has('roles.guru')
                ->has('roles.wali_kelas')
                ->where('lmsData.meta.role', 'wali_kelas')
                ->where('lmsData.meta.context_user_id', $homeroom->id)
                ->has('lmsData.rombels', 1)
                ->where('lmsData.rombels.0.id', $context['rombel_a']->id)
                ->has('lmsData.users', 3)
                ->where('lmsData.users', fn ($users) => $users->count() === 3 && $users->firstWhere('id', $context['student_a']->id)['parent_phone'] === '081234567890' && ! $users->contains('id', $context['other_student']->id))
                ->has('lmsData.teaching_assignments', 1)
                ->where('lmsData.teaching_assignments.0.id', $context['teaching_assignment_a']->id)
                ->has('lmsData.assignments', 1)
                ->where('lmsData.assignments.0.id', $context['assignment_a']->id)
                ->has('lmsData.counseling_logs', 1)
                ->where('lmsData.counseling_logs.0.student_id', $context['student_a']->id)
                ->has('lmsData.teacher_journals', 0)
            );

    }

    public function test_non_homeroom_teacher_cannot_enter_wali_role_or_wali_routes(): void
    {
        $context = $this->createLmsContext();
        $regularTeacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($regularTeacher)
            ->get(route('dashboard', ['role' => 'wali_kelas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialRole', 'guru')
                ->has('roles', 1)
                ->has('roles.guru')
                ->where('lmsData.meta.role', 'guru')
                ->has('lmsData.counseling_logs', 0)
            );

        $this->actingAs($regularTeacher)
            ->post(route('wali.attendance.store'), [
                'rombel_id' => $context['rombel_a']->id,
                'date' => '2026-12-10',
                'records' => [
                    ['student_id' => $context['student_a']->id, 'status' => 'Hadir'],
                ],
            ])
            ->assertForbidden();

        $legacyWaliWithoutHomeroom = User::factory()->create(['role' => 'wali_kelas']);

        $this->actingAs($legacyWaliWithoutHomeroom)
            ->get(route('dashboard', ['role' => 'wali_kelas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialRole', 'guru')
                ->has('roles', 1)
                ->has('roles.guru')
            );

        $this->actingAs($legacyWaliWithoutHomeroom)
            ->post(route('wali.attendance.store'), [
                'rombel_id' => $context['rombel_a']->id,
                'date' => '2026-12-10',
                'records' => [
                    ['student_id' => $context['student_a']->id, 'status' => 'Hadir'],
                ],
            ])
            ->assertForbidden();
    }

    public function test_principal_receives_aggregate_data_without_counseling_or_sensitive_profiles(): void
    {
        $context = $this->createLmsContext();
        $principal = User::factory()->create(['role' => 'kepsek']);

        $this->actingAs($principal)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('initialRole', 'kepsek')
                ->has('roles', 1)
                ->has('roles.kepsek')
                ->where('lmsData.meta.role', 'kepsek')
                ->where('lmsData.meta.context_user_id', $principal->id)
                ->has('lmsData.rombels', 2)
                ->has('lmsData.teaching_assignments', 2)
                ->has('lmsData.assignments', 2)
                ->has('lmsData.counseling_logs', 0)
                ->has('lmsData.teacher_journals', 1)
                ->where('canManageMaterials', false)
                ->where('lmsData.context_user.parent_phone', null)
                ->has('materials', 2)
                ->has('meetingAssignments', 2)
            );

        $this->actingAs($principal)
            ->post(route('guru.materi.store'), [
                'meeting_id' => $context['meeting_a']->id,
                'title' => 'Tidak boleh',
                'mapel_key' => 'TBSM-PMSM',
                'meeting_number' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($principal)
            ->post(route('wali.counseling.store'), [
                'student_id' => $context['student_a']->id,
                'rombel_id' => $context['rombel_a']->id,
                'date' => '2026-12-10',
                'type' => 'Akademik',
                'note' => 'Tidak boleh',
            ])
            ->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function createLmsContext(): array
    {
        $academicYear = AcademicYear::create([
            'year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
            'start_date' => '2026-07-13',
            'end_date' => '2026-12-19',
            'effective_days' => 108,
        ]);
        $department = Department::create([
            'code' => 'TBSM',
            'name' => 'Teknik dan Bisnis Sepeda Motor',
        ]);
        $rombelA = Rombel::create([
            'academic_year_id' => $academicYear->id,
            'department_id' => $department->id,
            'name' => 'X TBSM A',
            'grade_level' => '10',
            'capacity' => 36,
        ]);
        $rombelB = Rombel::create([
            'academic_year_id' => $academicYear->id,
            'department_id' => Department::create([
                'code' => 'PBS',
                'name' => 'Perbankan Syariah',
            ])->id,
            'name' => 'X PBS',
            'grade_level' => '10',
            'capacity' => 36,
        ]);

        $teacherA = User::factory()->create(['role' => 'guru']);
        $teacherB = User::factory()->create(['role' => 'guru']);
        $studentA = User::factory()->create(['role' => 'siswa']);
        $studentB = User::factory()->create(['role' => 'siswa']);
        $otherStudent = User::factory()->create(['role' => 'siswa']);

        $rombelA->students()->attach($studentA->id, ['enrollment_status' => 'active']);
        $rombelA->students()->attach($studentB->id, ['enrollment_status' => 'active']);
        $rombelB->students()->attach($otherStudent->id, ['enrollment_status' => 'active']);

        StudentProfile::factory()->create(['user_id' => $studentA->id, 'parent_phone' => '081234567890']);
        StudentProfile::factory()->create(['user_id' => $studentB->id, 'parent_phone' => '081234567891']);
        StudentProfile::factory()->create(['user_id' => $otherStudent->id, 'parent_phone' => '081234567892']);

        $subjectA = Subject::create([
            'code' => 'PMSM',
            'name' => 'Pemeliharaan Mesin Sepeda Motor',
            'category' => 'Kejuruan Produktif',
            'department_id' => $department->id,
            'target_grade' => '10',
            'hours_per_week' => 6,
            'kkm' => 75,
        ]);
        $subjectB = Subject::create([
            'code' => 'LPS',
            'name' => 'Layanan Lembaga Perbankan Syariah',
            'category' => 'Kejuruan Produktif',
            'department_id' => $rombelB->department_id,
            'target_grade' => '10',
            'hours_per_week' => 6,
            'kkm' => 78,
        ]);

        $teachingAssignmentA = TeachingAssignment::create([
            'academic_year_id' => $academicYear->id,
            'rombel_id' => $rombelA->id,
            'subject_id' => $subjectA->id,
            'teacher_id' => $teacherA->id,
            'hours_per_week' => 6,
            'room' => 'Bengkel TBSM 1',
        ]);
        $teachingAssignmentB = TeachingAssignment::create([
            'academic_year_id' => $academicYear->id,
            'rombel_id' => $rombelB->id,
            'subject_id' => $subjectB->id,
            'teacher_id' => $teacherB->id,
            'hours_per_week' => 6,
            'room' => 'Mini Bank Syariah',
        ]);

        $meetingA = Meeting::create([
            'teaching_assignment_id' => $teachingAssignmentA->id,
            'number' => 1,
            'title' => 'Pertemuan A',
            'date' => '2026-12-10',
        ]);
        $meetingB = Meeting::create([
            'teaching_assignment_id' => $teachingAssignmentB->id,
            'number' => 1,
            'title' => 'Pertemuan B',
            'date' => '2026-12-10',
        ]);

        $materialPublished = Material::create([
            'meeting_id' => $meetingA->id,
            'mapel_key' => 'TBSM-PMSM',
            'meeting_number' => 1,
            'title' => 'Materi A Publik',
            'is_published' => true,
        ]);
        Material::create([
            'meeting_id' => $meetingA->id,
            'mapel_key' => 'TBSM-PMSM',
            'meeting_number' => 1,
            'title' => 'Materi A Draft',
            'is_published' => false,
        ]);
        Material::create([
            'meeting_id' => $meetingB->id,
            'mapel_key' => 'PBS-LPS',
            'meeting_number' => 1,
            'title' => 'Materi B Publik',
            'is_published' => true,
        ]);

        $assignmentA = Assignment::create([
            'meeting_id' => $meetingA->id,
            'title' => 'Tugas A',
            'submission_mode' => 'both',
            'is_published' => true,
        ]);
        $assignmentB = Assignment::create([
            'meeting_id' => $meetingB->id,
            'title' => 'Tugas B',
            'submission_mode' => 'both',
            'is_published' => true,
        ]);

        AssignmentSubmission::create([
            'assignment_id' => $assignmentA->id,
            'student_id' => $studentA->id,
            'submitted_at' => now(),
        ]);
        AssignmentSubmission::create([
            'assignment_id' => $assignmentA->id,
            'student_id' => $studentB->id,
            'submitted_at' => now(),
        ]);
        AssignmentSubmission::create([
            'assignment_id' => $assignmentB->id,
            'student_id' => $otherStudent->id,
            'submitted_at' => now(),
        ]);

        CounselingLog::create([
            'student_id' => $studentA->id,
            'rombel_id' => $rombelA->id,
            'date' => '2026-12-10',
            'type' => 'Akademik',
            'note' => 'Catatan konseling A',
        ]);
        CounselingLog::create([
            'student_id' => $otherStudent->id,
            'rombel_id' => $rombelB->id,
            'date' => '2026-12-10',
            'type' => 'Akademik',
            'note' => 'Catatan konseling B',
        ]);

        TeacherJournal::create([
            'teacher_id' => $teacherA->id,
            'teaching_assignment_id' => $teachingAssignmentA->id,
            'date' => '2026-12-10',
            'topic' => 'Jurnal A',
        ]);

        return [
            'academic_year' => $academicYear,
            'rombel_a' => $rombelA,
            'rombel_b' => $rombelB,
            'teacher_a' => $teacherA,
            'teacher_b' => $teacherB,
            'student_a' => $studentA,
            'student_b' => $studentB,
            'other_student' => $otherStudent,
            'teaching_assignment_a' => $teachingAssignmentA,
            'teaching_assignment_b' => $teachingAssignmentB,
            'meeting_a' => $meetingA,
            'meeting_b' => $meetingB,
            'material_published' => $materialPublished,
            'assignment_a' => $assignmentA,
            'assignment_b' => $assignmentB,
        ];
    }
}
