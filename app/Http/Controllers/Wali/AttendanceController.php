<?php

namespace App\Http\Controllers\Wali;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wali\StoreAttendanceRequest;
use App\Models\Attendance;
use App\Models\Rombel;
use Illuminate\Http\RedirectResponse;

class AttendanceController extends Controller
{
    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = $request->user();
        $rombel = Rombel::query()->findOrFail($data['rombel_id']);

        if ($user && $user->role !== 'admin') {
            abort_unless($rombel->homeroom_teacher_id === $user->id, 403, 'Anda bukan wali kelas rombel ini.');
        }

        foreach ($data['records'] as $record) {
            Attendance::query()->updateOrCreate(
                [
                    'rombel_id' => $rombel->id,
                    'student_id' => $record['student_id'],
                    'date' => $data['date'],
                ],
                [
                    'status' => $record['status'],
                    'note' => $record['note'] ?? null,
                    'recorded_by' => $user?->id,
                ]
            );
        }

        notify()->success()->title('Berhasil')->message('Presensi berhasil disimpan.')->send();

        return back();
    }
}
