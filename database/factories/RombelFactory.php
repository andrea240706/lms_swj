<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\Rombel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rombel>
 */
class RombelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $grade = fake()->randomElement(['10', '11', '12']);

        return [
            'academic_year_id' => AcademicYear::factory(),
            'department_id' => Department::factory(),
            'name' => $grade.' '.fake()->unique()->bothify('??? #'),
            'grade_level' => $grade,
            'homeroom_teacher_id' => null,
            'room' => fake()->bothify('Ruang ##'),
            'capacity' => 36,
        ];
    }
}
