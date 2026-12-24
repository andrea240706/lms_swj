<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Rombel;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $profileKeys = ['gender', 'parent_name', 'parent_relation', 'parent_phone', 'address', 'document_status'];
        $profile = array_intersect_key($data, array_flip($profileKeys));
        $rombelId = $data['rombel_id'] ?? null;
        $data = array_diff_key($data, array_flip([...$profileKeys, 'rombel_id']));

        $data['role'] = $data['role'] === 'wali' ? 'wali_kelas' : $data['role'];

        if ($data['role'] === 'siswa') {
            $this->ensureRombelCapacity(null, $rombelId);
        }

        $data['password'] = Hash::make($data['password'] ?? 'password');
        $data['is_active'] = $data['is_active'] ?? true;
        $data['email_verified_at'] = now();

        $user = User::create($data);

        if ($user->role === 'siswa' && $this->hasProfileData($profile)) {
            StudentProfile::updateOrCreate(['user_id' => $user->id], $profile);
        }

        if ($user->role === 'siswa') {
            $this->syncStudentRombel($user, $rombelId);
        }

        notify()->success()->title('Berhasil')->message('Pengguna berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $profileKeys = ['gender', 'parent_name', 'parent_relation', 'parent_phone', 'address', 'document_status'];
        $profile = array_intersect_key($data, array_flip($profileKeys));
        $rombelId = $data['rombel_id'] ?? null;
        $hasRombelId = $request->has('rombel_id');
        $data = array_diff_key($data, array_flip([...$profileKeys, 'rombel_id']));

        $data['role'] = $data['role'] === 'wali' ? 'wali_kelas' : $data['role'];

        if ($data['role'] === 'siswa' && $hasRombelId) {
            $this->ensureRombelCapacity($user, $rombelId);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        if ($user->role === 'siswa' && $this->hasProfileData($profile)) {
            StudentProfile::updateOrCreate(['user_id' => $user->id], $profile);
        }

        if ($user->role === 'siswa' && $hasRombelId) {
            $this->syncStudentRombel($user, $rombelId);
        } elseif ($user->role !== 'siswa') {
            $user->rombels()->detach();
        }

        notify()->success()->title('Berhasil')->message('Pengguna berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()?->id === $user->id, 422, 'Tidak dapat menghapus akun sendiri.');

        $user->delete();

        notify()->success()->title('Berhasil')->message('Pengguna berhasil dihapus.')->send();

        return back();
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function hasProfileData(array $profile): bool
    {
        return collect($profile)->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();
    }

    private function syncStudentRombel(User $student, ?int $rombelId): void
    {
        if ($rombelId === null) {
            $student->rombels()->detach();

            return;
        }

        if (Rombel::query()->whereKey($rombelId)->doesntExist()) {
            return;
        }

        $student->rombels()->sync([$rombelId => ['enrollment_status' => 'active']]);
    }

    private function ensureRombelCapacity(?User $student, ?int $rombelId): void
    {
        if ($rombelId === null) {
            return;
        }

        $rombel = Rombel::query()->find($rombelId);

        if ($rombel === null) {
            return;
        }

        $currentIds = $student?->rombels()->pluck('rombels.id')->all() ?? [];

        if (! in_array($rombelId, $currentIds, true) && $rombel->students()->count() >= $rombel->capacity) {
            throw ValidationException::withMessages([
                'rombel_id' => "Kapasitas rombel {$rombel->name} sudah penuh.",
            ]);
        }
    }
}
