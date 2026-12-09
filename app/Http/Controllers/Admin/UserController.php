<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $profileKeys = ['gender', 'parent_name', 'parent_relation', 'parent_phone', 'address', 'document_status'];
        $profile = array_intersect_key($data, array_flip($profileKeys));
        $data = array_diff_key($data, array_flip($profileKeys));

        $data['role'] = $data['role'] === 'wali' ? 'wali_kelas' : $data['role'];
        $data['password'] = Hash::make($data['password'] ?? 'password');
        $data['is_active'] = $data['is_active'] ?? true;
        $data['email_verified_at'] = now();

        $user = User::create($data);

        if ($user->role === 'siswa' && $this->hasProfileData($profile)) {
            StudentProfile::updateOrCreate(['user_id' => $user->id], $profile);
        }

        notify()->success()->title('Berhasil')->message('Pengguna berhasil ditambahkan.')->send();

        return back();
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $profileKeys = ['gender', 'parent_name', 'parent_relation', 'parent_phone', 'address', 'document_status'];
        $profile = array_intersect_key($data, array_flip($profileKeys));
        $data = array_diff_key($data, array_flip($profileKeys));

        $data['role'] = $data['role'] === 'wali' ? 'wali_kelas' : $data['role'];

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $user->update($data);

        if ($user->role === 'siswa' && $this->hasProfileData($profile)) {
            StudentProfile::updateOrCreate(['user_id' => $user->id], $profile);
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
}
