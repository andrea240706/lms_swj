<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\StoreStudentGradeRequest;
use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StudentGradeController extends Controller
{
    public function store(StoreStudentGradeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $assignment = TeachingAssignment::query()->findOrFail($data['teaching_assignment_id']);
        $user = $request->user();

        if ($user && $user->role !== 'admin') {
            abort_unless($assignment->teacher_id === $user->id, 403, 'Anda bukan pengajar pada kelas ini.');
        }

        $data['predicate'] = $data['predicate'] ?? $this->predicateFor($data['score'] ?? null);
        $data['graded_by'] = $user?->id;

        StudentGrade::query()->updateOrCreate(
            [
                'teaching_assignment_id' => $assignment->id,
                'student_id' => $data['student_id'],
            ],
            $data
        );

        notify()->success()->title('Berhasil')->message('Nilai berhasil disimpan.')->send();

        return back();
    }

    public function destroy(Request $request, StudentGrade $studentGrade): RedirectResponse
    {
        $user = $request->user();

        if ($user && $user->role !== 'admin') {
            abort_unless($studentGrade->teachingAssignment?->teacher_id === $user->id, 403, 'Anda tidak berhak menghapus nilai ini.');
        }

        $studentGrade->delete();

        notify()->success()->title('Berhasil')->message('Nilai berhasil dihapus.')->send();

        return back();
    }

    private function predicateFor(?int $score): ?string
    {
        return match (true) {
            $score === null => null,
            $score >= 90 => 'A',
            $score >= 80 => 'B',
            $score >= 70 => 'C',
            $score >= 60 => 'D',
            default => 'E',
        };
    }
}
