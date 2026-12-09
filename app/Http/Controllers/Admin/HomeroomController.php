<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesLmsEntities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHomeroomRequest;
use App\Models\Rombel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class HomeroomController extends Controller
{
    use ResolvesLmsEntities;

    public function update(UpdateHomeroomRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $rombel = ! empty($data['rombel_id'])
            ? Rombel::query()->find($data['rombel_id'])
            : $this->rombelByName($data['rombel'] ?? null);

        if ($rombel === null) {
            throw ValidationException::withMessages([
                'rombel' => 'Rombel tidak ditemukan.',
            ]);
        }

        $teacherId = $data['homeroom_teacher_id']
            ?? $this->userIdByName($data['waliName'] ?? null);

        $rombel->update([
            'homeroom_teacher_id' => $teacherId,
            'room' => $data['ruang'] ?? $rombel->room,
        ]);

        notify()->success()->title('Berhasil')->message('Wali kelas berhasil ditetapkan.')->send();

        return back();
    }
}
