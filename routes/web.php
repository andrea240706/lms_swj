<?php

use App\Http\Controllers\AcademicCalendarController;
use App\Http\Controllers\Admin\AcademicYearController as AdminAcademicYearController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Http\Controllers\Admin\HomeroomController as AdminHomeroomController;
use App\Http\Controllers\Admin\RombelController as AdminRombelController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\SubjectController as AdminSubjectController;
use App\Http\Controllers\Admin\SystemSettingController as AdminSystemSettingController;
use App\Http\Controllers\Admin\TeachingAssignmentController as AdminTeachingAssignmentController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AssignmentSubmissionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Guru\StudentGradeController as GuruStudentGradeController;
use App\Http\Controllers\Guru\TeacherJournalController as GuruTeacherJournalController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\MeetingVideoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Wali\AttendanceController as WaliAttendanceController;
use App\Http\Controllers\Wali\CounselingLogController as WaliCounselingLogController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/api/kalender-pendidikan', [AcademicCalendarController::class, 'index'])
    ->name('api.kalender-pendidikan');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Material download
    Route::get('/materi/{material}/files/{file}/download', [MaterialController::class, 'download'])
        ->scopeBindings()
        ->name('materials.files.download');

    // Assignment files download
    Route::get('/tugas/{assignment}/files/{file}/download', [AssignmentController::class, 'downloadFile'])
        ->scopeBindings()
        ->name('assignments.files.download');

    // Student submit assignment
    Route::post('/tugas/{assignment}/submit', [AssignmentSubmissionController::class, 'store'])
        ->name('assignments.submit');

    // Submission files download
    Route::get('/pengumpulan/{submission}/files/{file}/download', [AssignmentSubmissionController::class, 'downloadFile'])
        ->scopeBindings()
        ->name('submissions.files.download');
});

Route::middleware(['auth', 'verified', 'role:guru,teacher,admin'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {
        // Material management
        Route::post('/materi', [MaterialController::class, 'store'])->name('materi.store');
        Route::patch('/materi/{material}', [MaterialController::class, 'update'])->name('materi.update');
        Route::delete('/materi/{material}', [MaterialController::class, 'destroy'])->name('materi.destroy');
        Route::post('/materi/{material}/files', [MaterialController::class, 'storeFiles'])
            ->scopeBindings()
            ->name('materi.files.store');
        Route::delete('/materi/{material}/files/{file}', [MaterialController::class, 'destroyFile'])
            ->scopeBindings()
            ->name('materi.files.destroy');

        // Meeting management & activity ordering
        Route::post('/pertemuan', [MeetingController::class, 'store'])->name('pertemuan.store');
        Route::patch('/pertemuan/{meeting}', [MeetingController::class, 'update'])->name('pertemuan.update');
        Route::patch('/pertemuan/{meeting}/toggle-lock', [MeetingController::class, 'toggleLock'])->name('pertemuan.toggle-lock');
        Route::post('/pertemuan/{meeting}/reorder-activities', [MeetingController::class, 'reorderActivities'])->name('pertemuan.reorder-activities');
        Route::delete('/pertemuan/{meeting}', [MeetingController::class, 'destroy'])->name('pertemuan.destroy');

        // Assignment management
        Route::post('/tugas', [AssignmentController::class, 'store'])->name('tugas.store');
        Route::delete('/tugas/{assignment}', [AssignmentController::class, 'destroy'])->name('tugas.destroy');
        Route::delete('/tugas/{assignment}/files/{file}', [AssignmentController::class, 'destroyFile'])
            ->scopeBindings()
            ->name('tugas.files.destroy');
        Route::post('/pengumpulan/{submission}/grade', [AssignmentSubmissionController::class, 'grade'])
            ->name('pengumpulan.grade');

        // Video management
        Route::post('/video', [MeetingVideoController::class, 'store'])->name('video.store');
        Route::patch('/video/{video}', [MeetingVideoController::class, 'update'])->name('video.update');
        Route::delete('/video/{video}', [MeetingVideoController::class, 'destroy'])->name('video.destroy');

        // Nilai siswa
        Route::post('/nilai', [GuruStudentGradeController::class, 'store'])->name('nilai.store');
        Route::delete('/nilai/{studentGrade}', [GuruStudentGradeController::class, 'destroy'])->name('nilai.destroy');

        // Jurnal mengajar
        Route::post('/jurnal', [GuruTeacherJournalController::class, 'store'])->name('jurnal.store');
        Route::patch('/jurnal/{teacherJournal}', [GuruTeacherJournalController::class, 'update'])->name('jurnal.update');
        Route::delete('/jurnal/{teacherJournal}', [GuruTeacherJournalController::class, 'destroy'])->name('jurnal.destroy');
    });

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::post('/pengguna', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/pengguna/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::post('/tahun-ajaran', [AdminAcademicYearController::class, 'store'])->name('academic-years.store');
        Route::patch('/tahun-ajaran/{academicYear}', [AdminAcademicYearController::class, 'update'])->name('academic-years.update');
        Route::delete('/tahun-ajaran/{academicYear}', [AdminAcademicYearController::class, 'destroy'])->name('academic-years.destroy');

        Route::post('/jurusan', [AdminDepartmentController::class, 'store'])->name('departments.store');
        Route::patch('/jurusan/{department}', [AdminDepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/jurusan/{department}', [AdminDepartmentController::class, 'destroy'])->name('departments.destroy');

        Route::post('/rombel', [AdminRombelController::class, 'store'])->name('rombels.store');
        Route::patch('/rombel/{rombel}', [AdminRombelController::class, 'update'])->name('rombels.update');
        Route::delete('/rombel/{rombel}', [AdminRombelController::class, 'destroy'])->name('rombels.destroy');

        Route::post('/mapel', [AdminSubjectController::class, 'store'])->name('subjects.store');
        Route::patch('/mapel/{subject}', [AdminSubjectController::class, 'update'])->name('subjects.update');
        Route::delete('/mapel/{subject}', [AdminSubjectController::class, 'destroy'])->name('subjects.destroy');

        Route::post('/plotting', [AdminTeachingAssignmentController::class, 'store'])->name('teaching-assignments.store');
        Route::patch('/plotting/{teachingAssignment}', [AdminTeachingAssignmentController::class, 'update'])->name('teaching-assignments.update');
        Route::delete('/plotting/{teachingAssignment}', [AdminTeachingAssignmentController::class, 'destroy'])->name('teaching-assignments.destroy');

        Route::post('/jadwal', [AdminScheduleController::class, 'store'])->name('schedules.store');
        Route::post('/jadwal/salin', [AdminScheduleController::class, 'clone'])->name('schedules.clone');
        Route::patch('/jadwal/{schedule}', [AdminScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/jadwal/{schedule}', [AdminScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::patch('/wali-kelas', [AdminHomeroomController::class, 'update'])->name('homeroom.update');

        Route::put('/pengaturan', [AdminSystemSettingController::class, 'update'])->name('settings.update');
    });

Route::middleware(['auth', 'verified', 'role:wali_kelas,wali,admin'])
    ->prefix('wali')
    ->name('wali.')
    ->group(function () {
        Route::post('/presensi', [WaliAttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/konseling', [WaliCounselingLogController::class, 'store'])->name('counseling.store');
        Route::delete('/konseling/{counselingLog}', [WaliCounselingLogController::class, 'destroy'])->name('counseling.destroy');
    });

require __DIR__.'/auth.php';
