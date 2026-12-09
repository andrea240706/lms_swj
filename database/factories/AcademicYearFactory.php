<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->numberBetween(2024, 2030);

        return [
            'year' => $year.'/'.($year + 1),
            'semester' => fake()->randomElement(['Ganjil', 'Genap']),
            'is_active' => false,
            'start_date' => $year.'-07-15',
            'end_date' => $year.'-12-20',
            'effective_days' => fake()->numberBetween(100, 120),
        ];
    }
}
