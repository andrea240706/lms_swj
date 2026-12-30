<?php

namespace App\Services\Lms;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\CounselingLog;
use App\Models\Department;
use App\Models\Material;
use App\Models\Meeting;
use App\Models\MeetingVideo;
use App\Models\Rombel;
use App\Models\Schedule;
use App\Models\StudentGrade;
use App\Models\Subject;
use App\Models\TeacherJournal;
use App\Models\TeachingAssignment;
use App\Models\User;

/**
 * Menyusun seluruh data LMS dari database untuk dikirim ke frontend.
 */
class DashboardDataService
{
    /**
     * @param  array{user_id?: int|null, rombel_id?: int|null}  $context
     * @return array<string, mixed>
     */
    public function build(?User $viewer, string $roleKey, array $context = []): array
    {
        $scope = $this->resolveScope($viewer, $roleKey);
        $contextUser = $this->resolveContextUser($viewer, $roleKey, $context['user_id'] ?? null);

        return [
            'meta' => [
                'role' => $roleKey,
                'context_user_id' => $contextUser?->id,
                'context_rombel_id' => $scope['is_admin'] ? ($context['rombel_id'] ?? null) : null,
                'generated_at' => now()->toIso8601String(),
            ],
            'context_user' => $this->mapUser($contextUser, $scope['include_profiles']),
            'users' => $this->users($scope),
            'departments' => $this->departments(),
            'academic_years' => $this->academicYears(),
            'rombels' => $this->rombels($scope),
            'subjects' => $this->subjects(),
            'teaching_assignments' => $this->teachingAssignments($scope),
            'schedules' => $this->schedules($scope),
            'meetings' => $this->meetings($scope),
            'materials' => $this->materials($scope),
            'meeting_videos' => $this->meetingVideos($scope),
            'assignments' => $this->assignments($scope),
            'attendances' => $this->attendances($scope),
            'student_grades' => $this->studentGrades($scope),
            'counseling_logs' => $this->counselingLogs($scope),
            'teacher_journals' => $this->teacherJournals($scope),
            'recent_activities' => $scope['show_activities'] ? $this->recentActivities() : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveScope(?User $viewer, string $roleKey): array
    {
        $empty = [
            'role' => $roleKey,
            'viewer_id' => $viewer?->id,
            'is_admin' => false,
            'include_profiles' => false,
            'user_ids' => [],
            'rombel_ids' => [],
            'student_ids' => [],
            'teaching_assignment_ids' => [],
            'can_view_unpublished' => false,
            'counseling_mode' => 'none',
            'journals_mode' => 'none',
            'show_activities' => false,
        ];

        if ($viewer === null || ! $viewer->hasSupportedRole()) {
            return $empty;
        }

        if (! $viewer->isAdmin() && ! $viewer->canActAsRole($roleKey)) {
            return $empty;
        }

        if ($viewer->isAdmin()) {
            return [
                ...$empty,
                'viewer_id' => $viewer->id,
                'is_admin' => true,
                'include_profiles' => true,
                'user_ids' => null,
                'rombel_ids' => null,
                'student_ids' => null,
                'teaching_assignment_ids' => null,
                'can_view_unpublished' => true,
                'counseling_mode' => 'all',
                'journals_mode' => 'all',
                'show_activities' => true,
            ];
        }

        if ($viewer->isPrincipal()) {
            return [
                ...$empty,
                'viewer_id' => $viewer->id,
                'user_ids' => null,
                'rombel_ids' => null,
                'student_ids' => null,
                'teaching_assignment_ids' => null,
                'journals_mode' => 'all',
            ];
        }

        if ($viewer->isStudent() && $roleKey === 'siswa') {
            $rombelIds = $viewer->rombels()
                ->wherePivot('enrollment_status', 'active')
                ->pluck('rombels.id')
                ->all();
            $assignmentIds = TeachingAssignment::query()
                ->whereIn('rombel_id', $rombelIds)
                ->pluck('id')
                ->all();

            return [
                ...$empty,
                'viewer_id' => $viewer->id,
                'user_ids' => [$viewer->id],
                'rombel_ids' => $rombelIds,
                'student_ids' => [$viewer->id],
                'teaching_assignment_ids' => $assignmentIds,
            ];
        }

        if ($viewer->isTeacher() && in_array($roleKey, ['guru', 'wali_kelas'], true)) {
            if ($roleKey === 'wali_kelas') {
                $rombelIds = $viewer->homeroomRombels()->pluck('id')->all();
                $assignmentIds = TeachingAssignment::query()
                    ->whereIn('rombel_id', $rombelIds)
                    ->pluck('id')
                    ->all();
            } else {
                $assignments = $viewer->teachingAssignments()->get(['id', 'rombel_id']);
                $assignmentIds = $assignments->pluck('id')->all();
                $rombelIds = $assignments->pluck('rombel_id')->unique()->values()->all();
            }

            $studentIds = Rombel::query()
                ->whereIn('id', $rombelIds)
                ->with('students:id')
                ->get()
                ->flatMap(fn (Rombel $rombel) => $rombel->students->pluck('id'))
                ->unique()
                ->values()
                ->all();

            return [
                ...$empty,
                'viewer_id' => $viewer->id,
                'include_profiles' => $roleKey === 'wali_kelas',
                'user_ids' => array_values(array_unique([$viewer->id, ...$studentIds])),
                'rombel_ids' => $rombelIds,
                'student_ids' => $studentIds,
                'teaching_assignment_ids' => $assignmentIds,
                'can_view_unpublished' => $roleKey === 'guru',
                'counseling_mode' => $roleKey === 'wali_kelas' ? 'students' : 'none',
                'journals_mode' => $roleKey === 'guru' ? 'own' : 'none',
            ];
        }

        return $empty;
    }

    private function resolveContextUser(?User $viewer, string $roleKey, ?int $userId): ?User
    {
        if ($viewer === null || ! $viewer->hasSupportedRole()) {
            return null;
        }

        if (! $viewer->isAdmin()) {
            return $viewer;
        }

        if ($userId !== null) {
            $selected = User::query()->find($userId);

            if ($selected !== null && $this->matchesRoleKey($selected, $roleKey)) {
                return $selected;
            }
        }

        if ($roleKey === 'admin') {
            return $viewer;
        }

        if ($this->matchesRoleKey($viewer, $roleKey)) {
            return $viewer;
        }

        $query = User::query();

        match ($roleKey) {
            'siswa' => $query->whereIn('role', ['student', 'siswa']),
            'guru' => $query->whereIn('role', ['teacher', 'guru', 'wali', 'wali_kelas']),
            'wali_kelas' => $query->whereIn('role', ['teacher', 'guru', 'wali', 'wali_kelas'])->whereHas('homeroomRombels'),
            'kepsek' => $query->whereIn('role', ['kepsek', 'principal']),
            'admin' => $query->where('role', 'admin'),
            default => $query->whereRaw('1 = 0'),
        };

        return $query->orderBy('id')->first();
    }

    private function matchesRoleKey(User $user, string $roleKey): bool
    {
        return match ($roleKey) {
            'siswa' => $user->isStudent(),
            'guru' => $user->isTeacher(),
            'wali_kelas' => $user->isTeacher() && $user->isHomeroomTeacher(),
            'kepsek' => $user->isPrincipal(),
            'admin' => $user->isAdmin(),
            default => false,
        };
    }

    /**
     * @return array<int, array{title: string, detail: string, date: string, timestamp: int}>
     */
    private function recentActivities(): array
    {
        $activities = collect();

        User::query()->latest('updated_at')->limit(5)->get(['name', 'created_at', 'updated_at'])
            ->each(function (User $user) use ($activities): void {
                $activities->push([
                    'title' => $user->updated_at->gt($user->created_at) ? 'Akun diperbarui' : 'Akun ditambahkan',
                    'detail' => $user->name,
                    'date' => $user->updated_at->toIso8601String(),
                    'timestamp' => $user->updated_at->timestamp,
                ]);
            });

        Rombel::query()->latest('updated_at')->limit(5)->get(['name', 'created_at', 'updated_at'])
            ->each(function (Rombel $rombel) use ($activities): void {
                $activities->push([
                    'title' => $rombel->updated_at->gt($rombel->created_at) ? 'Rombel diperbarui' : 'Rombel ditambahkan',
                    'detail' => $rombel->name,
                    'date' => $rombel->updated_at->toIso8601String(),
                    'timestamp' => $rombel->updated_at->timestamp,
                ]);
            });

        TeachingAssignment::query()->with(['subject:id,name', 'teacher:id,name'])
            ->latest('updated_at')->limit(5)->get(['id', 'subject_id', 'teacher_id', 'created_at', 'updated_at'])
            ->each(function (TeachingAssignment $assignment) use ($activities): void {
                $activities->push([
                    'title' => $assignment->updated_at->gt($assignment->created_at) ? 'Plotting guru diperbarui' : 'Guru ditugaskan',
                    'detail' => trim(($assignment->teacher?->name ?? 'Guru').' - '.($assignment->subject?->name ?? 'Mapel')),
                    'date' => $assignment->updated_at->toIso8601String(),
                    'timestamp' => $assignment->updated_at->timestamp,
                ]);
            });

        return $activities->sortByDesc('timestamp')->take(6)->values()->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function mapUser(?User $user, bool $includeProfiles = true): ?array
    {
        if ($user === null) {
            return null;
        }

        $user->loadMissing(['studentProfile', 'rombels:id,name']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'role' => $user->role,
            'role_key' => $user->getRoleKey(),
            'is_active' => (bool) $user->is_active,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'avatar_path' => $user->avatar_path,
            'gender' => $includeProfiles ? $user->studentProfile?->gender : null,
            'parent_name' => $includeProfiles ? $user->studentProfile?->parent_name : null,
            'parent_relation' => $includeProfiles ? $user->studentProfile?->parent_relation : null,
            'parent_phone' => $includeProfiles ? $user->studentProfile?->parent_phone : null,
            'address' => $includeProfiles ? $user->studentProfile?->address : null,
            'document_status' => $includeProfiles ? $user->studentProfile?->document_status : null,
            'rombel_ids' => $user->rombels->pluck('id')->values()->all(),
            'rombels' => $user->rombels->pluck('name')->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function users(array $scope): array
    {
        $query = User::query()
            ->with(['rombels:id,name'])
            ->orderBy('name');

        if ($scope['include_profiles']) {
            $query->with('studentProfile');
        }

        if ($scope['user_ids'] !== null) {
            $query->whereIn('id', $scope['user_ids']);
        }

        return $query->get()
            ->map(fn (User $user): array => $this->mapUser($user, $scope['include_profiles']) ?? [])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function departments(): array
    {
        return Department::query()
            ->with('headOfDepartment:id,name')
            ->withCount(['rombels', 'subjects'])
            ->orderBy('name')
            ->get()
            ->map(fn (Department $department): array => [
                'id' => $department->id,
                'code' => $department->code,
                'name' => $department->name,
                'description' => $department->description,
                'head_of_department_id' => $department->head_of_department_id,
                'head_of_department' => $department->headOfDepartment?->name,
                'rombels_count' => $department->rombels_count,
                'subjects_count' => $department->subjects_count,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function academicYears(): array
    {
        return AcademicYear::query()
            ->orderByDesc('is_active')
            ->orderByDesc('year')
            ->get()
            ->map(fn (AcademicYear $year): array => [
                'id' => $year->id,
                'year' => $year->year,
                'semester' => $year->semester,
                'is_active' => (bool) $year->is_active,
                'start_date' => $year->start_date?->toDateString(),
                'end_date' => $year->end_date?->toDateString(),
                'effective_days' => $year->effective_days,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function rombels(array $scope): array
    {
        $query = Rombel::query()
            ->with([
                'academicYear:id,year,semester',
                'department:id,code,name',
                'homeroomTeacher:id,name,username',
            ])
            ->withCount('students')
            ->orderBy('name');

        if ($scope['rombel_ids'] !== null) {
            $query->whereIn('id', $scope['rombel_ids']);
        }

        return $query->get()
            ->map(fn (Rombel $rombel): array => [
                'id' => $rombel->id,
                'name' => $rombel->name,
                'grade_level' => $rombel->grade_level,
                'capacity' => $rombel->capacity,
                'students_count' => $rombel->students_count,
                'academic_year_id' => $rombel->academic_year_id,
                'academic_year' => $rombel->academicYear
                    ? $rombel->academicYear->year.' - '.$rombel->academicYear->semester
                    : null,
                'department_id' => $rombel->department_id,
                'department' => $rombel->department?->code,
                'department_name' => $rombel->department?->name,
                'homeroom_teacher_id' => $rombel->homeroom_teacher_id,
                'homeroom_teacher' => $rombel->homeroomTeacher?->name,
                'homeroom_teacher_username' => $rombel->homeroomTeacher?->username,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function subjects(): array
    {
        return Subject::query()
            ->with('department:id,code,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Subject $subject): array => [
                'id' => $subject->id,
                'code' => $subject->code,
                'name' => $subject->name,
                'category' => $subject->category,
                'target_grade' => $subject->target_grade,
                'hours_per_week' => $subject->hours_per_week,
                'kkm' => $subject->kkm,
                'department_id' => $subject->department_id,
                'department' => $subject->department?->code,
                'department_name' => $subject->department?->name,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function teachingAssignments(array $scope): array
    {
        $query = TeachingAssignment::query()
            ->with([
                'academicYear:id,year,semester',
                'rombel:id,name,grade_level',
                'subject:id,code,name,kkm,category',
                'teacher:id,name,username',
            ])
            ->withCount(['meetings', 'schedules'])
            ->orderBy('id');

        if ($scope['teaching_assignment_ids'] !== null) {
            $query->whereIn('id', $scope['teaching_assignment_ids']);
        }

        return $query->get()
            ->map(fn (TeachingAssignment $assignment): array => [
                'id' => $assignment->id,
                'academic_year_id' => $assignment->academic_year_id,
                'academic_year' => $assignment->academicYear
                    ? $assignment->academicYear->year.' - '.$assignment->academicYear->semester
                    : null,
                'rombel_id' => $assignment->rombel_id,
                'rombel' => $assignment->rombel?->name,
                'subject_id' => $assignment->subject_id,
                'subject' => $assignment->subject?->name,
                'subject_code' => $assignment->subject?->code,
                'subject_kkm' => $assignment->subject?->kkm,
                'subject_category' => $assignment->subject?->category,
                'teacher_id' => $assignment->teacher_id,
                'teacher' => $assignment->teacher?->name,
                'teacher_username' => $assignment->teacher?->username,
                'hours_per_week' => $assignment->hours_per_week,
                'room' => $assignment->room,
                'meetings_count' => $assignment->meetings_count,
                'schedules_count' => $assignment->schedules_count,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function schedules(array $scope): array
    {
        $query = Schedule::query()
            ->with([
                'teachingAssignment.subject:id,name,code',
                'teachingAssignment.teacher:id,name',
                'teachingAssignment.rombel:id,name',
                'teachingAssignment.academicYear:id,year,semester',
            ])
            ->orderBy('day')
            ->orderBy('start_time');

        if ($scope['teaching_assignment_ids'] !== null) {
            $query->whereIn('teaching_assignment_id', $scope['teaching_assignment_ids']);
        }

        return $query->get()
            ->map(fn (Schedule $schedule): array => [
                'id' => $schedule->id,
                'teaching_assignment_id' => $schedule->teaching_assignment_id,
                'academic_year_id' => $schedule->teachingAssignment?->academic_year_id,
                'day' => $schedule->day,
                'time_slot' => $schedule->time_slot,
                'start_time' => $schedule->start_time,
                'end_time' => $schedule->end_time,
                'room' => $schedule->room,
                'status' => $schedule->status,
                'subject' => $schedule->teachingAssignment?->subject?->name,
                'subject_code' => $schedule->teachingAssignment?->subject?->code,
                'teacher' => $schedule->teachingAssignment?->teacher?->name,
                'rombel' => $schedule->teachingAssignment?->rombel?->name,
                'academic_year' => $schedule->teachingAssignment?->academicYear
                    ? $schedule->teachingAssignment->academicYear->year.' - '.$schedule->teachingAssignment->academicYear->semester
                    : null,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function meetings(array $scope): array
    {
        $query = Meeting::query()
            ->with([
                'teachingAssignment.subject:id,name,code',
                'teachingAssignment.rombel:id,name',
                'teachingAssignment.teacher:id,name',
            ])
            ->orderBy('date')
            ->orderBy('number');

        if ($scope['teaching_assignment_ids'] !== null) {
            $query->whereIn('teaching_assignment_id', $scope['teaching_assignment_ids']);
        }

        return $query->get()
            ->map(fn (Meeting $meeting): array => [
                'id' => $meeting->id,
                'teaching_assignment_id' => $meeting->teaching_assignment_id,
                'number' => $meeting->number,
                'title' => $meeting->title,
                'date' => $meeting->date?->toDateString(),
                'start_time' => $meeting->start_time,
                'end_time' => $meeting->end_time,
                'summary' => $meeting->summary,
                'status' => $meeting->status,
                'is_locked' => (bool) $meeting->is_locked,
                'subject' => $meeting->teachingAssignment?->subject?->name,
                'subject_code' => $meeting->teachingAssignment?->subject?->code,
                'rombel' => $meeting->teachingAssignment?->rombel?->name,
                'teacher' => $meeting->teachingAssignment?->teacher?->name,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function materials(array $scope): array
    {
        $query = Material::query()
            ->with(['files', 'meeting:id,number,title,teaching_assignment_id'])
            ->latest()
            ->latest('id');

        if ($scope['teaching_assignment_ids'] !== null) {
            $query->whereHas('meeting', fn ($meeting) => $meeting->whereIn('teaching_assignment_id', $scope['teaching_assignment_ids']));
        }

        if (! $scope['can_view_unpublished']) {
            $query->where('is_published', true);
        }

        return $query->get()
            ->map(fn (Material $material): array => [
                'id' => $material->id,
                'meeting_id' => $material->meeting_id,
                'mapel_key' => $material->mapel_key,
                'meeting_number' => $material->meeting_number,
                'title' => $material->title,
                'description' => $material->description,
                'content_html' => $material->content_html,
                'link_url' => $material->link_url,
                'is_published' => (bool) $material->is_published,
                'available_from' => optional($material->available_from)->toIso8601String(),
                'available_until' => optional($material->available_until)->toIso8601String(),
                'files' => $material->files->map(fn ($file): array => [
                    'id' => $file->id,
                    'original_name' => $file->original_name,
                    'mime_type' => $file->mime_type,
                    'extension' => $file->extension,
                    'size' => $file->size,
                ])->all(),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function meetingVideos(array $scope): array
    {
        $query = MeetingVideo::query()
            ->with('meeting:id,number,title,teaching_assignment_id')
            ->orderBy('id');

        if ($scope['teaching_assignment_ids'] !== null) {
            $query->whereHas('meeting', fn ($meeting) => $meeting->whereIn('teaching_assignment_id', $scope['teaching_assignment_ids']));
        }

        if (! $scope['can_view_unpublished']) {
            $query->where('is_published', true);
        }

        return $query->get()
            ->map(fn (MeetingVideo $video): array => [
                'id' => $video->id,
                'meeting_id' => $video->meeting_id,
                'title' => $video->title,
                'url' => $video->url,
                'provider' => $video->provider,
                'is_published' => (bool) $video->is_published,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function assignments(array $scope): array
    {
        $query = Assignment::query()
            ->with([
                'meeting.teachingAssignment.subject:id,name,code',
                'meeting.teachingAssignment.rombel:id,name',
                'files',
                'submissions' => function ($submissions) use ($scope): void {
                    if ($scope['role'] === 'siswa') {
                        $submissions->where('student_id', $scope['viewer_id']);
                    } elseif ($scope['role'] === 'wali_kelas') {
                        $submissions->whereIn('student_id', $scope['student_ids']);
                    }
                },
                'submissions.student:id,name',
            ])
            ->orderBy('id');

        if ($scope['teaching_assignment_ids'] !== null) {
            $query->whereHas('meeting', fn ($meeting) => $meeting->whereIn('teaching_assignment_id', $scope['teaching_assignment_ids']));
        }

        if (! $scope['can_view_unpublished']) {
            $query->where('is_published', true);
        }

        return $query->get()
            ->map(fn (Assignment $assignment): array => [
                'id' => $assignment->id,
                'meeting_id' => $assignment->meeting_id,
                'title' => $assignment->title,
                'instructions_html' => $assignment->instructions_html,
                'attachment_link_url' => $assignment->attachment_link_url,
                'submission_mode' => $assignment->submission_mode,
                'available_from' => optional($assignment->available_from)->toIso8601String(),
                'available_until' => optional($assignment->available_until)->toIso8601String(),
                'submission_opens_at' => optional($assignment->submission_opens_at)->toIso8601String(),
                'submission_due_at' => optional($assignment->submission_due_at)->toIso8601String(),
                'allow_late_submission' => (bool) $assignment->allow_late_submission,
                'allow_revision' => (bool) $assignment->allow_revision,
                'is_published' => (bool) $assignment->is_published,
                'meeting_number' => $assignment->meeting?->number,
                'subject' => $assignment->meeting?->teachingAssignment?->subject?->name,
                'subject_code' => $assignment->meeting?->teachingAssignment?->subject?->code,
                'rombel' => $assignment->meeting?->teachingAssignment?->rombel?->name,
                'files' => $assignment->files->map(fn ($file): array => [
                    'id' => $file->id,
                    'original_name' => $file->original_name,
                    'mime_type' => $file->mime_type,
                    'size' => $file->size,
                ])->all(),
                'submissions' => $assignment->submissions->map(fn ($submission): array => [
                    'id' => $submission->id,
                    'student_id' => $submission->student_id,
                    'student_name' => $submission->student?->name,
                    'link_url' => $submission->link_url,
                    'note' => $submission->note,
                    'submitted_at' => optional($submission->submitted_at)->toIso8601String(),
                    'is_late' => (bool) $submission->is_late,
                    'score' => $submission->score,
                    'feedback' => $submission->feedback,
                    'graded_at' => optional($submission->graded_at)->toIso8601String(),
                ])->all(),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function attendances(array $scope): array
    {
        $query = Attendance::query()->orderByDesc('date');

        if ($scope['rombel_ids'] !== null) {
            $query->whereIn('rombel_id', $scope['rombel_ids']);
        }

        if ($scope['student_ids'] !== null) {
            $query->whereIn('student_id', $scope['student_ids']);
        }

        return $query->get()
            ->map(fn (Attendance $attendance): array => [
                'id' => $attendance->id,
                'rombel_id' => $attendance->rombel_id,
                'student_id' => $attendance->student_id,
                'date' => $attendance->date?->toDateString(),
                'status' => $attendance->status,
                'note' => $attendance->note,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function studentGrades(array $scope): array
    {
        $query = StudentGrade::query();

        if ($scope['role'] === 'siswa') {
            $query->where('student_id', $scope['viewer_id']);
        } elseif ($scope['role'] === 'wali_kelas') {
            $query->whereIn('student_id', $scope['student_ids']);
        } elseif ($scope['role'] === 'guru') {
            if ($scope['teaching_assignment_ids'] !== null) {
                $query->whereIn('teaching_assignment_id', $scope['teaching_assignment_ids']);
            }
            if ($scope['student_ids'] !== null) {
                $query->whereIn('student_id', $scope['student_ids']);
            }
        }

        return $query->get()
            ->map(fn (StudentGrade $grade): array => [
                'id' => $grade->id,
                'teaching_assignment_id' => $grade->teaching_assignment_id,
                'student_id' => $grade->student_id,
                'score' => $grade->score,
                'predicate' => $grade->predicate,
                'note' => $grade->note,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function counselingLogs(array $scope): array
    {
        if ($scope['counseling_mode'] === 'none') {
            return [];
        }

        $query = CounselingLog::query()->orderByDesc('date');

        if ($scope['counseling_mode'] === 'students' && $scope['student_ids'] !== null) {
            $query->whereIn('student_id', $scope['student_ids']);
        }

        return $query->get()
            ->map(fn (CounselingLog $log): array => [
                'id' => $log->id,
                'student_id' => $log->student_id,
                'rombel_id' => $log->rombel_id,
                'date' => $log->date?->toDateString(),
                'type' => $log->type,
                'note' => $log->note,
                'action' => $log->action,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<int, array<string, mixed>>
     */
    private function teacherJournals(array $scope): array
    {
        if ($scope['journals_mode'] === 'none') {
            return [];
        }

        $query = TeacherJournal::query()->orderByDesc('date');

        if ($scope['journals_mode'] === 'own') {
            $query->where('teacher_id', $scope['viewer_id']);
        }

        return $query->get()
            ->map(fn (TeacherJournal $journal): array => [
                'id' => $journal->id,
                'teacher_id' => $journal->teacher_id,
                'teaching_assignment_id' => $journal->teaching_assignment_id,
                'meeting_id' => $journal->meeting_id,
                'date' => $journal->date?->toDateString(),
                'topic' => $journal->topic,
                'journal_status' => $journal->journal_status,
                'module_status' => $journal->module_status,
                'evaluation' => $journal->evaluation,
            ])
            ->all();
    }
}
