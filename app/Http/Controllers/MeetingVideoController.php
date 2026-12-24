<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Models\MeetingVideo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MeetingVideoController extends Controller
{
    /**
     * Store a video link for a meeting.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'meeting_id' => ['required', 'integer', 'exists:meetings,id'],
            'title' => ['required', 'string', 'max:180'],
            'url' => ['required', 'url', 'max:2048'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date'],
            'is_published' => ['boolean'],
        ]);

        $meeting = Meeting::with('teachingAssignment')->findOrFail($validated['meeting_id']);
        abort_unless($meeting->canBeManagedBy($request->user()), 403);

        $validated['provider'] = $this->resolveProvider($validated['url']);
        $validated['is_published'] = $request->boolean('is_published', true);
        $validated['sort_order'] = $meeting->nextActivitySortOrder();
        $validated['created_by'] = $request->user()->id;
        $validated['updated_by'] = $request->user()->id;

        foreach (['available_from', 'available_until'] as $field) {
            if (isset($validated[$field]) && trim((string) $validated[$field]) === '') {
                $validated[$field] = null;
            }
        }

        MeetingVideo::create($validated);

        notify()->success()->title('Berhasil')->message('Materi video berhasil ditambahkan.')->send();

        return back()->with('success', 'Materi video berhasil ditambahkan.');
    }

    /**
     * Update video.
     */
    public function update(Request $request, MeetingVideo $video): RedirectResponse
    {
        $video->loadMissing('meeting.teachingAssignment');
        abort_unless($video->meeting->canBeManagedBy($request->user()), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'url' => ['required', 'url', 'max:2048'],
            'available_from' => ['nullable', 'date'],
            'available_until' => ['nullable', 'date'],
            'is_published' => ['boolean'],
        ]);

        $validated['provider'] = $this->resolveProvider($validated['url']);
        $validated['is_published'] = $request->boolean('is_published', true);
        $validated['updated_by'] = $request->user()->id;

        foreach (['available_from', 'available_until'] as $field) {
            if (isset($validated[$field]) && trim((string) $validated[$field]) === '') {
                $validated[$field] = null;
            }
        }

        $video->update($validated);

        notify()->success()->title('Berhasil')->message('Materi video berhasil diperbarui.')->send();

        return back()->with('success', 'Materi video berhasil diperbarui.');
    }

    /**
     * Delete video.
     */
    public function destroy(Request $request, MeetingVideo $video): RedirectResponse
    {
        $video->loadMissing('meeting.teachingAssignment');
        abort_unless($video->meeting->canBeManagedBy($request->user()), 403);

        $video->delete();

        notify()->success()->title('Berhasil')->message('Materi video berhasil dihapus.')->send();

        return back()->with('success', 'Materi video berhasil dihapus.');
    }

    private function resolveProvider(string $url): string
    {
        if (preg_match('/(?:youtu\.be\/|youtube\.com)/i', $url)) {
            return 'youtube';
        }
        if (preg_match('/tiktok\.com/i', $url)) {
            return 'tiktok';
        }
        if (preg_match('/instagram\.com/i', $url)) {
            return 'instagram';
        }
        if (preg_match('/drive\.google\.com/i', $url)) {
            return 'drive';
        }

        return 'other';
    }
}
