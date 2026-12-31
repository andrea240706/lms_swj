<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoRoleSwitchController extends Controller
{
    /**
     * Determine whether quick demo role switching is enabled.
     */
    public static function isEnabled(): bool
    {
        return app()->environment(['local', 'testing'])
            || (bool) config('app.debug')
            || (bool) config('app.demo_quick_login', false);
    }

    /**
     * Demo role account definitions mapped to existing seeded accounts.
     *
     * @return array<string, array{email: string, label: string, badge: string}>
     */
    public static function demoAccountDefinitions(): array
    {
        return [
            'siswa' => [
                'email' => 'siswa@smk.sch.id',
                'label' => 'Siswa',
                'badge' => 'Peserta Didik',
            ],
            'guru' => [
                'email' => 'guru@smk.sch.id',
                'label' => 'Guru',
                'badge' => 'Guru Mapel',
            ],
            'wali_kelas' => [
                'email' => 'wali@smk.sch.id',
                'label' => 'Wali Kelas',
                'badge' => 'Wali Kelas',
            ],
            'kepsek' => [
                'email' => 'kepsek@smk.sch.id',
                'label' => 'Kepsek',
                'badge' => 'Kepala Sekolah',
            ],
            'admin' => [
                'email' => 'admin@smk.sch.id',
                'label' => 'Admin',
                'badge' => 'Administrator',
            ],
        ];
    }

    /**
     * Build the list of available demo roles for the frontend switcher.
     *
     * @return array<int, array{key: string, label: string, badge: string, name: string, email: string}>
     */
    public static function availableDemoRoles(): array
    {
        if (! self::isEnabled()) {
            return [];
        }

        $definitions = self::demoAccountDefinitions();
        $emails = array_column($definitions, 'email');
        $usersByEmail = User::query()
            ->whereIn('email', $emails)
            ->where('is_active', true)
            ->get(['id', 'name', 'email', 'role'])
            ->keyBy('email');

        $result = [];

        foreach ($definitions as $key => $meta) {
            $user = $usersByEmail->get($meta['email']);
            if (! $user) {
                $user = self::findFallbackUser($key);
            }

            if (! $user) {
                continue;
            }

            $result[] = [
                'key' => $key,
                'label' => $meta['label'],
                'badge' => $meta['badge'],
                'name' => $user->name,
                'email' => $user->email,
            ];
        }

        return $result;
    }

    /**
     * Switch the authenticated session directly to the demo account for the requested role.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(self::isEnabled(), 403);

        $validated = $request->validate([
            'role' => ['required', 'string', 'in:siswa,guru,wali,wali_kelas,kepsek,admin'],
        ]);

        $roleKey = $validated['role'] === 'wali' ? 'wali_kelas' : $validated['role'];
        $targetUser = $this->resolveTargetUser($roleKey);

        if (! $targetUser) {
            return back()->with('error', 'Akun demo untuk role tersebut belum tersedia.');
        }

        Auth::login($targetUser);
        $request->session()->regenerate();

        return redirect()->route('dashboard', ['role' => $roleKey]);
    }

    private function resolveTargetUser(string $roleKey): ?User
    {
        $definitions = self::demoAccountDefinitions();
        $email = $definitions[$roleKey]['email'] ?? null;

        if ($email !== null) {
            $user = User::query()
                ->where('email', $email)
                ->where('is_active', true)
                ->first();

            if ($user) {
                return $user;
            }
        }

        return self::findFallbackUser($roleKey);
    }

    private static function findFallbackUser(string $roleKey): ?User
    {
        $query = User::query()->where('is_active', true);

        return match ($roleKey) {
            'siswa' => $query->whereIn('role', ['siswa', 'student'])->first(),
            'guru' => $query->whereIn('role', ['guru', 'teacher'])->first(),
            'wali_kelas' => $query->where(function ($q) {
                $q->whereIn('role', ['wali', 'wali_kelas'])
                    ->orWhereHas('homeroomRombels');
            })->first(),
            'kepsek' => $query->whereIn('role', ['kepsek', 'principal'])->first(),
            'admin' => $query->where('role', 'admin')->first(),
            default => null,
        };
    }
}
