<?php

namespace Database\Factories;

use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentGrade>
 */
class StudentGradeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $score = fake()->numberBetween(60, 100);

        return [
            'teaching_assignment_id' => TeachingAssignment::factory(),
            'student_id' => User::factory(),
            'score' => $score,
            'predicate' => match (true) {
                $score >= 90 => 'A',
                $score >= 80 => 'B',
                $score >= 70 => 'C',
                default => 'D',
            },
            'note' => null,
            'graded_by' => null,
        ];
    }
}
