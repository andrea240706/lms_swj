<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'teaching_assignment_id',
    'number',
    'title',
    'date',
    'start_time',
    'end_time',
    'summary',
    'status',
    'is_locked',
    'created_by',
    'updated_by',
])]
class Meeting extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'date' => 'date',
            'is_locked' => 'boolean',
        ];
    }

    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(MeetingVideo::class);
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(Assignment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Determine whether the given user can manage this meeting and its activities.
     */
    public function canBeManagedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $this->loadMissing('teachingAssignment');

        return $user->isTeacher() && $this->teachingAssignment?->teacher_id === $user->id;
    }

    /**
     * Get the next sort order for a new activity inside this meeting.
     */
    public function nextActivitySortOrder(): int
    {
        $maxMaterial = (int) $this->materials()->max('sort_order');
        $maxVideo = (int) $this->videos()->max('sort_order');
        $maxAssignment = (int) $this->assignment()->max('sort_order');

        return max($maxMaterial, $maxVideo, $maxAssignment) + 1;
    }
}
