<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Rombel;
use App\Models\Subject;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardAcademicPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_switches_to_plotted_second_semester_and_its_student_subjects_on_start_date(): void
    {
        $this->travelTo('2031-01-04 08:00:00');

        $ganjil = AcademicYear::factory()->create([
            'year' => '2030/2031',
            'semester' => 'Ganjil',
            'is_active' => true,
            'start_date' => '2030-07-15',
            'end_date' => '2030-12-20',
        ]);
        $genap = AcademicYear::factory()->create([
            'year' => '2030/2031',
            'semester' => 'Genap',
            'start_date' => '2031-01-04',
            'end_date' => '2031-06-25',
        ]);
        $department = Department::factory()->create();
        $ganjilRombel = Rombel::factory()->create([
            'academic_year_id' => $ganjil->id,
            'department_id' => $department->id,
            'name' => 'XII RPL A Ganjil',
        ]);
        $genapRombel = Rombel::factory()->create([
            'academic_year_id' => $genap->id,
            'department_id' => $department->id,
            'name' => 'XII RPL A Genap',
        ]);
        $student = User::factory()->create(['role' => 'siswa']);
        $student->rombels()->attach($ganjilRombel->id, ['enrollment_status' => 'transferred']);
        $student->rombels()->attach($genapRombel->id, ['enrollment_status' => 'active']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $ganjilSubject = Subject::factory()->create(['name' => 'Mapel Semester Ganjil']);
        $genapSubject = Subject::factory()->create(['name' => 'Mapel Semester Genap']);
        TeachingAssignment::factory()->create([
            'academic_year_id' => $ganjil->id,
            'rombel_id' => $ganjilRombel->id,
            'subject_id' => $ganjilSubject->id,
            'teacher_id' => $teacher->id,
        ]);
        TeachingAssignment::factory()->create([
            'academic_year_id' => $genap->id,
            'rombel_id' => $genapRombel->id,
            'subject_id' => $genapSubject->id,
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('activeAcademicPeriod.year', '2030/2031')
                ->where('activeAcademicPeriod.semester', 'Genap')
                ->has('siswaCourses', 1)
                ->where('siswaCourses.0.name', 'Mapel Semester Genap')
                ->where('siswaCourses.0.semester', '2030/2031 (Genap)')
            );
    }
}
