<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Department;
use App\Models\Material;
use App\Models\Meeting;
use App\Models\MeetingVideo;
use App\Models\Rombel;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MeetingActivityChooserTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_create_toggle_lock_and_delete_meeting(): void
    {
        [$teacher, $otherTeacher, , $teachingAssignment] = $this->seedCourseContext();

        $this->actingAs($otherTeacher)
            ->post(route('guru.pertemuan.store'), [
                'teaching_assignment_id' => $teachingAssignment->id,
                'title' => 'Pertemuan Tidak Sah',
                'date' => '2026-08-01',
            ])
            ->assertForbidden();

        $this->actingAs($teacher)
            ->from('/dashboard')
            ->post(route('guru.pertemuan.store'), [
                'teaching_assignment_id' => $teachingAssignment->id,
                'title' => 'Pengenalan Laravel',
                'date' => '2026-08-01',
                'start_time' => '08:00',
                'end_time' => '10:00',
                'summary' => 'Instalasi dan struktur folder.',
            ])
            ->assertRedirect('/dashboard')
            ->assertSessionHasNoErrors();

        $meeting = Meeting::query()->firstOrFail();
        $this->assertSame(1, $meeting->number);
        $this->assertFalse($meeting->is_locked);

        $this->actingAs($teacher)
            ->patch(route('guru.pertemuan.toggle-lock', $meeting))
            ->assertRedirect();

        $this->assertTrue($meeting->fresh()->is_locked);

        $this->actingAs($teacher)
            ->delete(route('guru.pertemuan.destroy', $meeting))
            ->assertRedirect();

        $this->assertDatabaseMissing('meetings', ['id' => $meeting->id]);
    }

    public function test_teacher_can_add_and_reorder_activities_and_delete_assignment_cleanly(): void
    {
        Storage::fake('local');
        [$teacher, , , $teachingAssignment] = $this->seedCourseContext();

        $meeting = Meeting::create([
            'teaching_assignment_id' => $teachingAssignment->id,
            'number' => 1,
            'title' => 'Pertemuan 1',
            'date' => '2026-08-01',
            'status' => 'Sedang Berlangsung',
            'is_locked' => false,
            'created_by' => $teacher->id,
        ]);

        // 1. Add Material (File)
        $this->actingAs($teacher)
            ->post(route('guru.materi.store'), [
                'meeting_id' => $meeting->id,
                'mapel_key' => 'pwpb',
                'meeting_number' => 1,
                'title' => 'Modul PDF',
                'files' => [UploadedFile::fake()->create('modul.pdf', 50, 'application/pdf')],
            ])
            ->assertSessionHasNoErrors();

        // 2. Add Video
        $this->actingAs($teacher)
            ->post(route('guru.video.store'), [
                'meeting_id' => $meeting->id,
                'title' => 'Video Pengantar',
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            ])
            ->assertSessionHasNoErrors();

        // 3. Add Assignment
        $this->actingAs($teacher)
            ->post(route('guru.tugas.store'), [
                'meeting_id' => $meeting->id,
                'title' => 'Tugas Praktik 1',
                'submission_mode' => 'both',
                'is_published' => true,
            ])
            ->assertSessionHasNoErrors();

        $material = Material::query()->firstOrFail();
        $video = MeetingVideo::query()->firstOrFail();
        $assignment = Assignment::query()->firstOrFail();

        $this->assertSame(1, $material->sort_order);
        $this->assertSame(2, $video->sort_order);
        $this->assertSame(3, $assignment->sort_order);

        // Reorder: Assignment -> Video -> Material
        $this->actingAs($teacher)
            ->post(route('guru.pertemuan.reorder-activities', $meeting), [
                'items' => [
                    ['kind' => 'assignment', 'id' => $assignment->id],
                    ['kind' => 'video', 'id' => $video->id],
                    ['kind' => 'material', 'id' => $material->id],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $assignment->fresh()->sort_order);
        $this->assertSame(2, $video->fresh()->sort_order);
        $this->assertSame(3, $material->fresh()->sort_order);

        // Verify DashboardController returns activities in exact DB order
        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('guruCourses', 1)
                ->where('guruCourses.0.meetings.0.activities.0.kind', 'assignment')
                ->where('guruCourses.0.meetings.0.activities.1.kind', 'video')
                ->where('guruCourses.0.meetings.0.activities.2.kind', 'material')
            );

        // Delete assignment -> leaves zero assignment trace
        $this->actingAs($teacher)
            ->delete(route('guru.tugas.destroy', $assignment))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('assignments', ['id' => $assignment->id]);

        $this->actingAs($teacher)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guruCourses.0.meetings.0.assignment', null)
                ->has('guruCourses.0.meetings.0.activities', 2)
            );
    }

    public function test_enrolled_student_can_submit_assignment_and_teacher_can_grade_it(): void
    {
        Storage::fake('local');
        [$teacher, , $student, $teachingAssignment] = $this->seedCourseContext();
        $outsiderStudent = User::factory()->create(['role' => 'siswa']);

        $meeting = Meeting::create([
            'teaching_assignment_id' => $teachingAssignment->id,
            'number' => 1,
            'title' => 'Pertemuan 1',
            'date' => '2026-08-01',
            'status' => 'Sedang Berlangsung',
            'is_locked' => false,
            'created_by' => $teacher->id,
        ]);

        $assignment = Assignment::create([
            'meeting_id' => $meeting->id,
            'title' => 'Tugas Database',
            'submission_mode' => 'both',
            'is_published' => true,
            'sort_order' => 1,
            'created_by' => $teacher->id,
        ]);

        // Unenrolled student cannot submit
        $this->actingAs($outsiderStudent)
            ->postJson(route('assignments.submit', $assignment), [
                'link_url' => 'https://github.com/example/repo',
            ])
            ->assertForbidden();

        // Enrolled student submits
        $this->actingAs($student)
            ->postJson(route('assignments.submit', $assignment), [
                'link_url' => 'https://github.com/example/repo',
                'note' => 'Sudah dikerjakan.',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $submission = AssignmentSubmission::query()->firstOrFail();

        // Teacher grades submission
        $this->actingAs($teacher)
            ->post(route('guru.pengumpulan.grade', $submission), [
                'score' => 92,
                'feedback' => 'Sangat rapi!',
            ])
            ->assertSessionHasNoErrors();

        $submission->refresh();
        $this->assertSame(92, $submission->score);
        $this->assertSame('Sangat rapi!', $submission->feedback);
        $this->assertSame($teacher->id, $submission->graded_by);
    }

    /**
     * @return array{0: User, 1: User, 2: User, 3: TeachingAssignment}
     */
    private function seedCourseContext(): array
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $otherTeacher = User::factory()->create(['role' => 'guru']);
        $student = User::factory()->create(['role' => 'siswa']);

        $taYear = AcademicYear::create([
            'year' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
            'start_date' => '2026-07-13',
            'end_date' => '2026-12-19',
            'effective_days' => 108,
        ]);

        $department = Department::create([
            'code' => 'RPL',
            'name' => 'Rekayasa Perangkat Lunak',
        ]);

        $rombel = Rombel::create([
            'academic_year_id' => $taYear->id,
            'department_id' => $department->id,
            'name' => 'XII RPL 1',
            'grade_level' => '12',
            'room' => 'Lab RPL 1',
            'capacity' => 36,
        ]);

        $rombel->students()->attach($student->id, ['enrollment_status' => 'active']);

        $subject = Subject::create([
            'code' => 'PWPB',
            'name' => 'Pemrograman Web & Perangkat Bergerak',
            'category' => 'Kejuruan Produktif',
            'department_id' => $department->id,
            'target_grade' => '12',
            'hours_per_week' => 6,
            'kkm' => 78,
        ]);

        $teachingAssignment = TeachingAssignment::create([
            'academic_year_id' => $taYear->id,
            'rombel_id' => $rombel->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'hours_per_week' => 6,
            'room' => 'Lab RPL 1',
        ]);

        return [$teacher, $otherTeacher, $student, $teachingAssignment];
    }
}
