<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'password', 'role', 'is_active', 'last_login_at', 'avatar_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Determine if user can access the given Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin();
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return in_array($this->role, ['teacher', 'guru', 'wali', 'wali_kelas']);
    }

    public function isStudent(): bool
    {
        return in_array($this->role, ['student', 'siswa']);
    }

    public function isHomeroomTeacher(): bool
    {
        return $this->homeroomRombels()->exists();
    }

    public function isPrincipal(): bool
    {
        return in_array($this->role, ['kepsek', 'principal']);
    }

    public function hasSupportedRole(): bool
    {
        return in_array($this->role, [
            'admin',
            'guru', 'teacher',
            'siswa', 'student',
            'wali', 'wali_kelas',
            'kepsek', 'principal',
        ], true);
    }

    /**
     * Get the standard role key matching the 5 LMS UI roles.
     */
    public function getRoleKey(): string
    {
        return match ($this->role) {
            'admin' => 'admin',
            'student', 'siswa' => 'siswa',
            'teacher', 'guru' => 'guru',
            'wali', 'wali_kelas' => 'guru',
            'kepsek', 'principal' => 'kepsek',
            default => throw new \UnexpectedValueException("Unsupported user role [{$this->role}]."),
        };
    }

    /**
     * Get the LMS roles that this user may open.
     *
     * @return array<int, string>
     */
    public function availableRoleKeys(): array
    {
        if (! $this->hasSupportedRole()) {
            return [];
        }

        if ($this->isAdmin()) {
            return ['admin', 'kepsek', 'guru', 'wali_kelas', 'siswa'];
        }

        $roles = [];

        if ($this->isStudent()) {
            $roles[] = 'siswa';
        }

        if ($this->isTeacher()) {
            $roles[] = 'guru';
        }

        if ($this->isTeacher() && $this->isHomeroomTeacher()) {
            $roles[] = 'wali_kelas';
        }

        if ($this->isPrincipal()) {
            $roles[] = 'kepsek';
        }

        return array_values(array_unique($roles));
    }

    /**
     * Get the role that should be opened first for this user.
     */
    public function defaultRoleKey(): string
    {
        if (! $this->hasSupportedRole()) {
            return 'siswa';
        }

        if (! $this->isAdmin() && $this->isHomeroomTeacher() && (
            in_array($this->role, ['wali', 'wali_kelas'], true)
            || ! $this->teachingAssignments()->exists()
        )) {
            return 'wali_kelas';
        }

        return $this->getRoleKey();
    }

    /**
     * Determine whether this user may act as the given LMS role.
     */
    public function canActAsRole(string $roleKey): bool
    {
        return in_array($roleKey, $this->availableRoleKeys(), true);
    }

    /**
     * Rombel di mana siswa ini terdaftar (Auto-Inherit).
     */
    public function rombels(): BelongsToMany
    {
        return $this->belongsToMany(Rombel::class, 'rombel_students', 'student_id', 'rombel_id')
            ->withPivot('enrollment_status')
            ->withTimestamps();
    }

    /**
     * Rombel yang dibina sebagai Wali Kelas.
     */
    public function homeroomRombels(): HasMany
    {
        return $this->hasMany(Rombel::class, 'homeroom_teacher_id');
    }

    /**
     * Plotting mata pelajaran yang diampu guru ini.
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class, 'teacher_id');
    }

    /**
     * Profil kesiswaan (data orang tua, gender, alamat).
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * Catatan presensi siswa.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    /**
     * Nilai mata pelajaran siswa.
     */
    public function grades(): HasMany
    {
        return $this->hasMany(StudentGrade::class, 'student_id');
    }

    /**
     * Catatan konseling/bimbingan siswa.
     */
    public function counselingLogs(): HasMany
    {
        return $this->hasMany(CounselingLog::class, 'student_id');
    }

    /**
     * Jurnal mengajar guru.
     */
    public function teacherJournals(): HasMany
    {
        return $this->hasMany(TeacherJournal::class, 'teacher_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }
}
