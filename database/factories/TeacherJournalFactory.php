<?php

namespace Database\Factories;

use App\Models\TeacherJournal;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherJournal>
 */
class TeacherJournalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teacher_id' => User::factory(),
            'teaching_assignment_id' => TeachingAssignment::factory(),
            'meeting_id' => null,
            'date' => now()->toDateString(),
            'topic' => fake()->sentence(4),
            'journal_status' => 'Tertib Terisi',
            'module_status' => 'Lengkap',
            'evaluation' => fake()->randomElement(['Sangat Baik', 'Baik', 'Cukup']),
            'recorded_by' => null,
        ];
    }
}
