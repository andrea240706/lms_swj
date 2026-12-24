<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Material;
use App\Models\Meeting;
use App\Models\MeetingVideo;
use App\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MeetingController extends Controller
{
    /**
     * Store a new meeting for a teaching assignment.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'integer', 'exists:teaching_assignments,id'],
            'title' => ['required', 'string', 'max:180'],
            'date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'in:Terjadwal,Sedang Berlangsung,Selesai'],
            'is_locked' => ['boolean'],
        ]);

        $teachingAssignment = TeachingAssignment::findOrFail($validated['teaching_assignment_id']);
        $user = $request->user();

        abort_unless(
            $user->isAdmin() || ($user->isTeacher() && $teachingAssignment->teacher_id === $user->id),
            403,
            'Anda tidak berhak mengelola pertemuan untuk kelas ini.'
        );

        $nextNumber = (int) $teachingAssignment->meetings()->max('number') + 1;

        Meeting::create([
            'teaching_assignment_id' => $teachingAssignment->id,
            'number' => $nextNumber,
            'title' => $validated['title'],
            'date' => $validated['date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'summary' => isset($validated['summary']) && trim($validated['summary']) !== '' ? $validated['summary'] : null,
            'status' => $validated['status'] ?? 'Sedang Berlangsung',
            'is_locked' => $request->boolean('is_locked', false),
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);

        notify()->success()->title('Berhasil')->message("Pertemuan {$nextNumber} berhasil ditambahkan.")->send();

        return back()->with('success', "Pertemuan {$nextNumber} berhasil ditambahkan.");
    }

    /**
     * Update a meeting's metadata.
     */
    public function update(Request $request, Meeting $meeting): RedirectResponse
    {
        abort_unless($meeting->canBeManagedBy($request->user()), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'string', 'in:Terjadwal,Sedang Berlangsung,Selesai'],
            'is_locked' => ['boolean'],
        ]);

        $meeting->update([
            'title' => $validated['title'],
            'date' => $validated['date'],
            'start_time' => $validated['start_time'] ?? null,
            'end_time' => $validated['end_time'] ?? null,
            'summary' => isset($validated['summary']) && trim($validated['summary']) !== '' ? $validated['summary'] : null,
            'status' => $validated['status'] ?? $meeting->status,
            'is_locked' => $request->has('is_locked') ? $request->boolean('is_locked') : $meeting->is_locked,
            'updated_by' => $request->user()->id,
        ]);

        notify()->success()->title('Berhasil')->message('Detail pertemuan berhasil diperbarui.')->send();

        return back()->with('success', 'Detail pertemuan berhasil diperbarui.');
    }

    /**
     * Toggle meeting lock state for students.
     */
    public function toggleLock(Request $request, Meeting $meeting): RedirectResponse
    {
        abort_unless($meeting->canBeManagedBy($request->user()), 403);

        $meeting->update([
            'is_locked' => ! $meeting->is_locked,
            'updated_by' => $request->user()->id,
        ]);

        $message = $meeting->is_locked
            ? 'Pertemuan dikunci untuk siswa.'
            : 'Pertemuan dibuka untuk siswa.';

        notify()->success()->title('Berhasil')->message($message)->send();

        return back()->with('success', $message);
    }

    /**
     * Reorder activities (materials, videos, assignments) within a meeting.
     */
    public function reorderActivities(Request $request, Meeting $meeting): RedirectResponse
    {
        abort_unless($meeting->canBeManagedBy($request->user()), 403);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.kind' => ['required', 'string', 'in:material,video,assignment'],
            'items.*.id' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($validated, $meeting, $request): void {
            foreach ($validated['items'] as $index => $item) {
                $sortOrder = $index + 1;

                match ($item['kind']) {
                    'material' => Material::query()
                        ->where('meeting_id', $meeting->id)
                        ->where('id', $item['id'])
                        ->update([
                            'sort_order' => $sortOrder,
                            'updated_by' => $request->user()->id,
                        ]),
                    'video' => MeetingVideo::query()
                        ->where('meeting_id', $meeting->id)
                        ->where('id', $item['id'])
                        ->update([
                            'sort_order' => $sortOrder,
                            'updated_by' => $request->user()->id,
                        ]),
                    'assignment' => Assignment::query()
                        ->where('meeting_id', $meeting->id)
                        ->where('id', $item['id'])
                        ->update([
                            'sort_order' => $sortOrder,
                            'updated_by' => $request->user()->id,
                        ]),
                };
            }
        });

        notify()->success()->title('Berhasil')->message('Urutan aktivitas berhasil diperbarui.')->send();

        return back()->with('success', 'Urutan aktivitas berhasil diperbarui.');
    }

    /**
     * Delete a meeting and all stored activity files inside it.
     */
    public function destroy(Request $request, Meeting $meeting): RedirectResponse
    {
        abort_unless($meeting->canBeManagedBy($request->user()), 403);

        $storedFiles = [];

        $meeting->load(['materials.files', 'assignment.files', 'assignment.submissions.files']);

        foreach ($meeting->materials as $material) {
            foreach ($material->files as $file) {
                $storedFiles[] = ['disk' => $file->disk, 'path' => $file->path];
            }
        }

        if ($meeting->assignment) {
            foreach ($meeting->assignment->files as $file) {
                $storedFiles[] = ['disk' => $file->disk, 'path' => $file->path];
            }

            foreach ($meeting->assignment->submissions as $submission) {
                foreach ($submission->files as $file) {
                    $storedFiles[] = ['disk' => $file->disk, 'path' => $file->path];
                }
            }
        }

        $meeting->materials()->delete();
        $meeting->delete();

        foreach ($storedFiles as $storedFile) {
            Storage::disk($storedFile['disk'])->delete($storedFile['path']);
        }

        notify()->success()->title('Berhasil')->message('Pertemuan berhasil dihapus.')->send();

        return back()->with('success', 'Pertemuan berhasil dihapus.');
    }
}
