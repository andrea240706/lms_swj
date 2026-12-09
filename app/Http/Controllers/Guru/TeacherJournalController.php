<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\StoreTeacherJournalRequest;
use App\Http\Requests\Guru\UpdateTeacherJournalRequest;
use App\Models\TeacherJournal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeacherJournalController extends Controller
{
    public function store(StoreTeacherJournalRequest $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['teacher_id'] = $request->user()?->id;
        $data['recorded_by'] = $request->user()?->id;

        TeacherJournal::create($data);

        notify()->success()->title('Berhasil')->message('Jurnal mengajar berhasil disimpan.')->send();

        return back();
    }

    public function update(UpdateTeacherJournalRequest $request, TeacherJournal $teacherJournal): RedirectResponse
    {
        abort_unless(
            $request->user()?->role === 'admin' || $teacherJournal->teacher_id === $request->user()?->id,
            403,
            'Anda tidak berhak mengubah jurnal ini.'
        );

        $teacherJournal->update($this->validated($request));

        notify()->success()->title('Berhasil')->message('Jurnal mengajar berhasil diperbarui.')->send();

        return back();
    }

    public function destroy(Request $request, TeacherJournal $teacherJournal): RedirectResponse
    {
        abort_unless(
            $request->user()?->role === 'admin' || $teacherJournal->teacher_id === $request->user()?->id,
            403,
            'Anda tidak berhak menghapus jurnal ini.'
        );

        $teacherJournal->delete();

        notify()->success()->title('Berhasil')->message('Jurnal mengajar berhasil dihapus.')->send();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(FormRequest $request): array
    {
        return $request->validated();
    }
}
