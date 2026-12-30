<?php

namespace Tests\Feature;

use App\Models\Rombel;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_prepares_tbsm_demo_and_migrates_legacy_wali(): void
    {
        $legacyWali = User::factory()->create([
            'email' => 'wali.xdkv1@smk.sch.id',
            'username' => 'wali.xdkv1@smk.sch.id',
            'role' => 'wali',
        ]);

        $this->seed();

        $wali = User::query()->where('email', 'wali@smk.sch.id')->firstOrFail();
        $student = User::query()->where('email', 'siswa@smk.sch.id')->firstOrFail();

        $this->assertSame($legacyWali->id, $wali->id);
        $this->assertSame('wali@smk.sch.id', $wali->username);
        $this->assertTrue($wali->is_active);
        $this->assertDatabaseMissing('users', ['email' => 'wali.xdkv1@smk.sch.id']);

        $this->assertDatabaseHas('departments', ['code' => 'TBSM']);
        $this->assertDatabaseHas('departments', ['code' => 'PBS']);
        $this->assertDatabaseMissing('departments', ['code' => 'RPL']);
        $this->assertDatabaseMissing('departments', ['code' => 'DKV']);

        $rombel = Rombel::query()->where('name', 'X TBSM A')->firstOrFail();

        $this->assertSame($wali->id, $rombel->homeroom_teacher_id);
        $this->assertDatabaseHas('rombel_students', [
            'rombel_id' => $rombel->id,
            'student_id' => $student->id,
            'enrollment_status' => 'active',
        ]);
        $this->assertSame(2, TeachingAssignment::query()->where('rombel_id', $rombel->id)->count());
    }
}
