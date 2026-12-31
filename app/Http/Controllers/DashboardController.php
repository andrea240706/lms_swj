<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\DemoRoleSwitchController;
use App\Http\Resources\AssignmentResource;
use App\Http\Resources\MaterialResource;
use App\Http\Resources\MeetingVideoResource;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Material;
use App\Models\Meeting;
use App\Models\MeetingVideo;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\AcademicCalendarService;
use App\Services\Lms\DashboardDataService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the multi-role LMS dashboard.
     */
    public function index(
        Request $request,
        AcademicCalendarService $calendarService,
        DashboardDataService $dataService,
    ): Response {
        $user = $request->user();
        $availableRoles = $user?->availableRoleKeys() ?? [];
        $defaultRole = $user?->defaultRoleKey() ?? 'siswa';

        $requestedRole = $request->query('role');
        $simulatedRole = is_string($requestedRole) && in_array($requestedRole, $availableRoles, true)
            ? $requestedRole
            : $defaultRole;

        $allRoles = $this->buildRoleDefinitions($user);
        $roles = $user?->isAdmin()
            ? $allRoles
            : array_intersect_key($allRoles, array_flip($availableRoles));

        if (! isset($roles[$simulatedRole])) {
            $simulatedRole = array_key_first($roles) ?? $defaultRole;
        }
        $days = $calendarService->getWeekDays();
        $calendarEvents = $calendarService->getCombinedEvents((int) Carbon::now()->year);
        $context = $user?->isAdmin() ? [
            'user_id' => $request->integer('user') ?: null,
            'rombel_id' => $request->integer('rombel') ?: null,
        ] : [];
        $lmsData = $dataService->build($user, $simulatedRole, $context);

        $accessibleAssignmentIds = collect($lmsData['teaching_assignments'] ?? [])->pluck('id')->all();
        $canManageMaterials = $user !== null
            && ($user->isAdmin() || ($user->isTeacher() && $simulatedRole === 'guru'));

        $materials = Material::query()
            ->with(['files' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->whereHas('meeting', fn ($query) => $query->whereIn('teaching_assignment_id', $accessibleAssignmentIds))
            ->when(! $canManageMaterials, fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')
            ->latest()
            ->latest('id')
            ->get();

        $meetingVideos = MeetingVideo::query()
            ->whereHas('meeting', fn ($query) => $query->whereIn('teaching_assignment_id', $accessibleAssignmentIds))
            ->when(! $canManageMaterials, fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')
            ->get();

        $assignmentsData = Assignment::query()
            ->with(['files', 'submissions.files', 'submissions.student'])
            ->whereHas('meeting', fn ($query) => $query->whereIn('teaching_assignment_id', $accessibleAssignmentIds))
            ->when(! $canManageMaterials, fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')
            ->get();

        $today = Carbon::today();
        $activeAcademicYear = AcademicYear::query()
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->first()
            ?? AcademicYear::query()->where('is_active', true)->first();
        $activeAcademicYearId = $activeAcademicYear?->id;

        $guruTeachingAssignments = $this->queryTeachingAssignments($user, 'guru', $activeAcademicYearId);
        $siswaTeachingAssignments = $this->queryTeachingAssignments($user, 'siswa', $activeAcademicYearId);

        $guruCourses = $this->formatCourses($guruTeachingAssignments, $request, true);
        $siswaCourses = $this->formatCourses($siswaTeachingAssignments, $request, false);
        $studentAssignmentsSummary = $this->buildStudentAssignmentSummaries($siswaCourses);

        return Inertia::render('Dashboard', [
            'roles' => $roles,
            'initialRole' => isset($roles[$simulatedRole]) ? $simulatedRole : 'siswa',
            'days' => $days,
            'calendarEvents' => $calendarEvents,
            'activeAcademicPeriod' => $activeAcademicYear ? [
                'year' => $activeAcademicYear->year,
                'semester' => $activeAcademicYear->semester,
                'startDate' => $activeAcademicYear->start_date?->toDateString(),
                'endDate' => $activeAcademicYear->end_date?->toDateString(),
            ] : null,
            'todayDate' => Carbon::now()->toDateString(),
            'todayDayNum' => Carbon::now()->day,
            'initialAssignments' => $studentAssignmentsSummary,
            'currentUser' => $user,
            'demoRoles' => DemoRoleSwitchController::availableDemoRoles(),
            'lmsData' => $lmsData,
            'guruCourses' => $guruCourses,
            'siswaCourses' => $siswaCourses,
            'materials' => MaterialResource::collection($materials)->resolve($request),
            'meetingVideos' => MeetingVideoResource::collection($meetingVideos)->resolve($request),
            'meetingAssignments' => AssignmentResource::collection($assignmentsData)->resolve($request),
            'canManageMaterials' => $canManageMaterials,
            'materialConfig' => [
                'disk' => config('materials.disk'),
                'max_files' => config('materials.max_files_per_material'),
                'max_file_size_kb' => config('materials.max_file_size_kb'),
                'max_total_size_kb' => config('materials.max_total_size_kb'),
                'allowed_extensions' => config('materials.allowed_extensions'),
            ],
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function buildRoleDefinitions(?User $user): array
    {
        $roleKey = $user?->getRoleKey();
        $activeRombel = $user?->isStudent()
            ? $user->rombels()
                ->wherePivot('enrollment_status', 'active')
                ->with('department:id,code,name')
                ->orderByDesc('rombels.id')
                ->first()
            : null;
        $homeroomRombel = $user?->isTeacher()
            ? $user->homeroomRombels()
                ->with('department:id,code,name')
                ->withCount('students')
                ->orderByDesc('academic_year_id')
                ->orderByDesc('id')
                ->first()
            : null;
        $firstSubject = $user?->isTeacher()
            ? $user->teachingAssignments()->with('subject:id,name')->orderBy('id')->first()?->subject
            : null;

        $studentDepartment = $activeRombel?->department?->name;
        $studentName = $roleKey === 'siswa' ? $user->name : 'Pratinjau Siswa';
        $studentUsername = $roleKey === 'siswa' ? $user->username : null;

        $guruName = $roleKey === 'guru' ? $user->name : 'Pratinjau Guru Mapel';
        $guruUsername = $roleKey === 'guru' ? $user->username : null;

        $waliName = $user !== null && ($roleKey === 'guru' || $homeroomRombel !== null)
            ? $user->name
            : 'Pratinjau Wali Kelas';
        $waliSub = $homeroomRombel !== null
            ? 'Pembina Rombel '.$homeroomRombel->name.' - '.$homeroomRombel->students_count.' Siswa'
            : 'Belum ditetapkan sebagai wali kelas';

        return [
            'siswa' => [
                'id' => 'siswa',
                'label' => 'Siswa',
                'badge' => $activeRombel?->name ?? 'Belum ada rombel',
                'userName' => $studentName,
                'userSub' => 'NISN: '.($studentUsername ?? '-').' - '.($studentDepartment ?? 'Jurusan belum ditentukan'),
                'avatar' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80',
                'heroStyle' => 'hero-sage',
                'focusNote' => 'Akses sesi aktif, unduh modul belajar, dan kumpul tugas.',
                'tabs' => [
                    ['id' => 'home', 'label' => 'Home', 'icon' => 'home'],
                    ['id' => 'mapel', 'label' => 'Mapel', 'icon' => 'book'],
                    ['id' => 'tugas', 'label' => 'Tugas', 'icon' => 'task'],
                ],
            ],
            'guru' => [
                'id' => 'guru',
                'label' => 'Guru Mapel',
                'badge' => $firstSubject?->name ?? 'Guru Mapel',
                'userName' => $guruName,
                'userSub' => 'NIP: '.($guruUsername ?? '-').' - '.($firstSubject ? 'Pengampu '.$firstSubject->name : 'Pengampu mapel'),
                'avatar' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=150&auto=format&fit=crop&q=80',
                'heroStyle' => 'hero-blossom',
                'focusNote' => 'Kelola modul pembelajaran, kunci/buka bab materi, & nilai tugas cepat.',
                'tabs' => [
                    ['id' => 'home', 'label' => 'Dashboard', 'icon' => 'home'],
                    ['id' => 'mapel', 'label' => 'Kelas & Mapel', 'icon' => 'book'],
                    ['id' => 'rekapNilai', 'label' => 'Rekap Nilai', 'icon' => 'chart'],
                ],
            ],
            'wali_kelas' => [
                'id' => 'wali_kelas',
                'label' => 'Wali Kelas',
                'badge' => $homeroomRombel !== null ? 'Wali '.$homeroomRombel->name : 'Wali Kelas',
                'userName' => $waliName,
                'userSub' => $waliSub,
                'avatar' => 'https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=150&auto=format&fit=crop&q=80',
                'heroStyle' => 'hero-sky',
                'focusNote' => 'Early warning siswa bermasalah, presensi perwalian, & leger nilai rombel.',
                'tabs' => [
                    ['id' => 'home', 'label' => 'Dashboard', 'icon' => 'home'],
                    ['id' => 'presensiPagi', 'label' => 'Presensi Pagi', 'icon' => 'clock'],
                    ['id' => 'siswaPerwalian', 'label' => 'Data Siswa', 'icon' => 'user'],
                    ['id' => 'rekapNilai', 'label' => 'Rekap Nilai', 'icon' => 'chart'],
                ],
            ],
            'kepsek' => [
                'id' => 'kepsek',
                'label' => 'Kepala Sekolah',
                'badge' => 'Eksekutif',
                'userName' => $roleKey === 'kepsek' ? $user->name : 'Pratinjau Kepala Sekolah',
                'userSub' => 'Kepala Sekolah',
                'avatar' => 'https://images.unsplash.com/photo-1560250097-0b93528c311a?w=150&auto=format&fit=crop&q=80',
                'heroStyle' => 'hero-amber',
                'focusNote' => 'Pantauan makro KBM harian, rekapitulasi kehadiran siswa, dan supervisi kinerja guru.',
                'tabs' => [
                    ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
                    ['id' => 'kbm', 'label' => 'KBM & Siswa', 'icon' => 'book'],
                    ['id' => 'kinerja', 'label' => 'Kinerja Guru', 'icon' => 'user'],
                ],
            ],
            'admin' => [
                'id' => 'admin',
                'label' => 'Administrator',
                'badge' => 'Administrator',
                'userName' => $roleKey === 'admin' ? $user->name : 'Administrator Utama',
                'userSub' => 'Pengelola Sistem & Akademik Sekolah',
                'avatar' => 'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?w=150&auto=format&fit=crop&q=80',
                'heroStyle' => 'hero-lavender',
                'focusNote' => 'Kelola data sekolah, akun, penugasan guru, dan jadwal pelajaran.',
                'sections' => [
                    [
                        'title' => 'Ringkasan',
                        'tabs' => [
                            ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
                        ],
                    ],
                    [
                        'title' => 'Data Sekolah',
                        'tabs' => [
                            ['id' => 'tahunajaran', 'label' => 'Tahun Ajaran', 'icon' => 'clock'],
                            ['id' => 'jurusan', 'label' => 'Program Keahlian', 'icon' => 'folder'],
                            ['id' => 'pengguna', 'label' => 'Pengguna & Akun', 'icon' => 'user'],
                            ['id' => 'matapelajaran', 'label' => 'Mata Pelajaran', 'icon' => 'task'],
                            ['id' => 'rombel', 'label' => 'Rombel / Kelas', 'icon' => 'book'],
                        ],
                    ],
                    [
                        'title' => 'Penugasan & Jadwal',
                        'tabs' => [
                            ['id' => 'plottingguru', 'label' => 'Penugasan Guru & Mata Pelajaran', 'icon' => 'user'],
                            ['id' => 'walikelas', 'label' => 'Wali Kelas', 'icon' => 'shield'],
                            ['id' => 'jadwalpelajaran', 'label' => 'Jadwal Pelajaran', 'icon' => 'calendar'],
                        ],
                    ],
                ],
                'tabs' => [
                    ['id' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
                    ['id' => 'tahunajaran', 'label' => 'Tahun Ajaran', 'icon' => 'clock'],
                    ['id' => 'jurusan', 'label' => 'Program Keahlian', 'icon' => 'folder'],
                    ['id' => 'pengguna', 'label' => 'Pengguna & Akun', 'icon' => 'user'],
                    ['id' => 'matapelajaran', 'label' => 'Mata Pelajaran', 'icon' => 'task'],
                    ['id' => 'rombel', 'label' => 'Rombel / Kelas', 'icon' => 'book'],
                    ['id' => 'plottingguru', 'label' => 'Penugasan Guru & Mata Pelajaran', 'icon' => 'user'],
                    ['id' => 'walikelas', 'label' => 'Wali Kelas', 'icon' => 'shield'],
                    ['id' => 'jadwalpelajaran', 'label' => 'Jadwal Pelajaran', 'icon' => 'calendar'],
                ],
            ],
        ];
    }

    /**
     * Query teaching assignments from database for guru or siswa view.
     *
     * @return EloquentCollection<int, TeachingAssignment>
     */
    private function queryTeachingAssignments(?User $user, string $audience, ?int $activeAcademicYearId): EloquentCollection
    {
        if (! $user) {
            return new EloquentCollection;
        }

        $query = TeachingAssignment::query()
            ->when($activeAcademicYearId, fn ($q) => $q->where('academic_year_id', $activeAcademicYearId));

        if ($audience === 'guru') {
            if ($user->isTeacher()) {
                $query->where('teacher_id', $user->id);
            } elseif (! $user->isAdmin()) {
                return new EloquentCollection;
            }
        } else {
            if ($user->isStudent()) {
                $rombelIds = $user->rombels()
                    ->wherePivot('enrollment_status', 'active')
                    ->pluck('rombels.id');
                if ($rombelIds->isEmpty()) {
                    return new EloquentCollection;
                }
                $query->whereIn('rombel_id', $rombelIds);
            } elseif (! $user->isAdmin()) {
                return new EloquentCollection;
            }
        }

        return $query
            ->with([
                'academicYear',
                'subject',
                'rombel.students' => fn ($q) => $q->orderBy('name'),
                'teacher',
                'schedules',
                'meetings' => fn ($q) => $q->orderBy('number'),
                'meetings.materials' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'meetings.materials.files' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'meetings.videos' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'meetings.assignment.files' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
                'meetings.assignment.submissions.files',
                'meetings.assignment.submissions.student',
            ])
            ->orderBy('id')
            ->get();
    }

    /**
     * Format database teaching assignments into frontend course payloads.
     *
     * @param  EloquentCollection<int, TeachingAssignment>  $assignments
     * @return array<int, array<string, mixed>>
     */
    private function formatCourses(EloquentCollection $assignments, Request $request, bool $forTeacher): array
    {
        $palettes = [
            ['heroBg' => 'hero-sage', 'badgeColor' => 'bg-sage-light text-sage-dark border-[#C8DFCD]'],
            ['heroBg' => 'hero-blossom', 'badgeColor' => 'bg-blossom-light text-blossom-dark border-[#F3C6C6]'],
            ['heroBg' => 'hero-sky', 'badgeColor' => 'bg-sky-light text-sky-dark border-[#C2E0E8]'],
            ['heroBg' => 'hero-lavender', 'badgeColor' => 'bg-lavender-light text-lavender-dark border-[#D6D2E8]'],
            ['heroBg' => 'hero-amber', 'badgeColor' => 'bg-amberpastel-light text-amberpastel-dark border-[#F3D7AD]'],
        ];

        return $assignments->values()->map(function (TeachingAssignment $ta, int $index) use ($palettes, $request, $forTeacher): array {
            $palette = $palettes[$index % count($palettes)];
            $subject = $ta->subject;
            $rombel = $ta->rombel;
            $teacher = $ta->teacher;
            $mapelKey = Str::lower($subject?->code ?? "ta-{$ta->id}");

            $scheduleText = $ta->schedules->isNotEmpty()
                ? $ta->schedules->map(fn ($s): string => "{$s->day}, {$s->time_slot}")->implode(' - ')
                : 'Jadwal belum diatur';

            $students = $rombel?->students ?? collect();

            $meetings = $ta->meetings->map(function (Meeting $meeting) use ($request, $forTeacher, $rombel): array {
                $materials = $meeting->materials
                    ->when(! $forTeacher, fn ($c) => $c->where('is_published', true))
                    ->values();

                $videos = $meeting->videos
                    ->when(! $forTeacher, fn ($c) => $c->where('is_published', true))
                    ->values();

                $assignment = $meeting->assignment;
                if (! $forTeacher && $assignment && ! $assignment->is_published) {
                    $assignment = null;
                }

                $materialPayloads = MaterialResource::collection($materials)->resolve($request);
                $videoPayloads = MeetingVideoResource::collection($videos)->resolve($request);
                $assignmentPayload = $assignment ? (new AssignmentResource($assignment))->resolve($request) : null;

                $activities = collect();

                foreach ($materialPayloads as $mat) {
                    $activities->push([
                        'uid' => "material-{$mat['id']}",
                        'kind' => 'material',
                        'id' => $mat['id'],
                        'sort_order' => (int) ($mat['sort_order'] ?? 0),
                        'data' => $mat,
                    ]);
                }

                foreach ($videoPayloads as $vid) {
                    $activities->push([
                        'uid' => "video-{$vid['id']}",
                        'kind' => 'video',
                        'id' => $vid['id'],
                        'sort_order' => (int) ($vid['sort_order'] ?? 0),
                        'data' => $vid,
                    ]);
                }

                if ($assignmentPayload) {
                    $activities->push([
                        'uid' => "assignment-{$assignmentPayload['id']}",
                        'kind' => 'assignment',
                        'id' => $assignmentPayload['id'],
                        'sort_order' => (int) ($assignmentPayload['sort_order'] ?? 0),
                        'data' => $assignmentPayload,
                    ]);
                }

                $sortedActivities = $activities
                    ->sortBy(fn (array $item): array => [$item['sort_order'], $item['id']])
                    ->values()
                    ->all();

                $startTime = $meeting->start_time ? substr((string) $meeting->start_time, 0, 5) : null;
                $endTime = $meeting->end_time ? substr((string) $meeting->end_time, 0, 5) : null;
                $timeLabel = $startTime && $endTime ? "{$startTime} - {$endTime} WIB" : ($startTime ? "{$startTime} WIB" : '-');

                return [
                    'id' => $meeting->id,
                    'teaching_assignment_id' => $meeting->teaching_assignment_id,
                    'number' => $meeting->number,
                    'title' => $meeting->title,
                    'date' => $meeting->date?->toDateString(),
                    'date_label' => $meeting->date ? $meeting->date->locale('id')->translatedFormat('l, d F Y') : '-',
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'time' => $timeLabel,
                    'summary' => $meeting->summary,
                    'status' => $meeting->status,
                    'is_locked' => (bool) $meeting->is_locked,
                    'rombel' => $rombel?->name ?? '-',
                    'materials' => $materialPayloads,
                    'videos' => $videoPayloads,
                    'assignment' => $assignmentPayload,
                    'activities' => $sortedActivities,
                ];
            })->values()->all();

            $completedMeetings = collect($meetings)->where('status', 'Selesai')->count();

            $course = [
                'id' => $ta->id,
                'teaching_assignment_id' => $ta->id,
                'mapel_key' => $mapelKey,
                'code' => $subject?->code ?? '-',
                'name' => $subject?->name ?? '-',
                'shortName' => $subject?->name ?? '-',
                'category' => $subject?->category ?? 'Umum',
                'kkm' => (int) ($subject?->kkm ?? 75),
                'room' => $ta->room ?? '-',
                'dayTime' => $scheduleText,
                'semester' => $ta->academicYear ? "{$ta->academicYear->year} ({$ta->academicYear->semester})" : '-',
                'badgeColor' => $palette['badgeColor'],
                'heroBg' => $palette['heroBg'],
                'teacher' => $teacher?->name ?? '-',
                'teacher_id' => $ta->teacher_id,
                'rombel' => $rombel ? [$rombel->name] : [],
                'rombel_name' => $rombel?->name ?? '-',
                'totalStudents' => $students->count(),
                'completedMeetings' => $completedMeetings,
                'totalMeetings' => count($meetings),
                'schedules' => $ta->schedules->map(fn ($s): array => [
                    'id' => $s->id,
                    'day' => $s->day,
                    'time_slot' => $s->time_slot,
                    'start_time' => $s->start_time,
                    'end_time' => $s->end_time,
                    'room' => $s->room,
                ])->values()->all(),
                'meetings' => $meetings,
            ];

            if ($forTeacher) {
                $course['students'] = $students->map(fn (User $student): array => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'nisn' => $student->username,
                    'email' => $student->email,
                ])->values()->all();
            }

            return $course;
        })->all();
    }

    /**
     * Build flat assignment summary cards for student home/tugas tabs from real DB courses.
     *
     * @param  array<int, array<string, mixed>>  $siswaCourses
     * @return array<int, array<string, mixed>>
     */
    private function buildStudentAssignmentSummaries(array $siswaCourses): array
    {
        $items = [];

        foreach ($siswaCourses as $course) {
            foreach ($course['meetings'] as $meeting) {
                $assignment = $meeting['assignment'] ?? null;
                if (! $assignment || ! empty($meeting['is_locked'])) {
                    continue;
                }

                $sub = $assignment['user_submission'] ?? null;
                $status = 'Belum Dikerjakan';
                if ($sub) {
                    $status = $sub['score'] !== null ? 'Dinilai' : 'Menunggu Penilaian Guru';
                }

                $items[] = [
                    'id' => $assignment['id'],
                    'course_id' => $course['id'],
                    'meeting_id' => $meeting['id'],
                    'meeting_number' => $meeting['number'],
                    'subject' => $course['name'],
                    'title' => $assignment['title'],
                    'due' => $assignment['submission_due_at']
                        ? Carbon::parse($assignment['submission_due_at'])->locale('id')->translatedFormat('d M Y, H:i').' WIB'
                        : 'Tanpa tenggat',
                    'submission_due_at' => $assignment['submission_due_at'],
                    'status' => $status,
                    'score' => $sub['score'] ?? null,
                    'feedback' => $sub['feedback'] ?? null,
                ];
            }
        }

        return $items;
    }
}
