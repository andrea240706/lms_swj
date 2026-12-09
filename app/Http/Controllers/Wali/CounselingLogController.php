<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wali\StoreCounselingLogRequest;
use App\Models\CounselingLog;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CounselingLogController extends Controller
{
    public function store(StoreCounselingLogRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = $request->user();
        $this->authorizeStudent($user, $data);

        CounselingLog::create($data + ['recorded_by' => $user?->id]);

        notify()->success()->title('Berhasil')->message('Catatan konseling berhasil disimpan.')->send();

        return back();
    }

    public function destroy(Request $request, CounselingLog $counselingLog): RedirectResponse
    {
        abort_unless(
            $request->user()?->role === 'admin' || $counselingLog->recorded_by === $request->user()?->id,
            403,
            'Anda tidak berhak menghapus catatan ini.'
        );

        $counselingLog->delete();

        notify()->success()->title('Berhasil')->message('Catatan konseling berhasil dihapus.')->send();

        return back();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function authorizeStudent(?User $user, array $data): void
    {
        if (! $user || $user->role === 'admin') {
            return;
        }

        $rombel = $data['rombel_id']
            ? Rombel::query()->find($data['rombel_id'])
            : $user->homeroomRombels()->first();

        abort_unless(
            $rombel && $rombel->homeroom_teacher_id === $user->id,
            403,
            'Anda bukan wali kelas siswa ini.'
        );

        abort_unless(
            $rombel->students()->whereKey($data['student_id'])->exists(),
            422,
            'Siswa tidak terdaftar pada rombel Anda.'
        );
    }
}
