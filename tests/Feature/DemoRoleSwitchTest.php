<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoRoleSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_switch_demo_role(): void
    {
        $this->post(route('demo.switch-role'), ['role' => 'admin'])
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_switch_directly_between_all_5_demo_roles(): void
    {
        $this->seed();

        $siswa = User::query()->where('email', 'siswa@smk.sch.id')->firstOrFail();

        $this->actingAs($siswa);

        $targets = [
            'guru' => 'guru@smk.sch.id',
            'wali_kelas' => 'wali@smk.sch.id',
            'kepsek' => 'kepsek@smk.sch.id',
            'admin' => 'admin@smk.sch.id',
            'siswa' => 'siswa@smk.sch.id',
        ];

        foreach ($targets as $roleKey => $expectedEmail) {
            $response = $this->post(route('demo.switch-role'), [
                'role' => $roleKey,
            ]);

            $response->assertRedirect(route('dashboard', ['role' => $roleKey]));
            $this->assertAuthenticated();
            $this->assertSame($expectedEmail, auth()->user()?->email);
        }
    }

    public function test_dashboard_receives_all_5_demo_roles_for_quick_switching(): void
    {
        $this->seed();

        $siswa = User::query()->where('email', 'siswa@smk.sch.id')->firstOrFail();

        $this->actingAs($siswa)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->has('demoRoles', 5)
                ->where('demoRoles.0.key', 'siswa')
                ->where('demoRoles.1.key', 'guru')
                ->where('demoRoles.2.key', 'wali_kelas')
                ->where('demoRoles.3.key', 'kepsek')
                ->where('demoRoles.4.key', 'admin')
            );
    }

    public function test_invalid_role_is_rejected_when_switching_demo_role(): void
    {
        $user = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($user)
            ->post(route('demo.switch-role'), ['role' => 'super_admin'])
            ->assertSessionHasErrors('role');
    }
}
