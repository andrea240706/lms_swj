<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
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
