<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'code' => Str::upper(Str::substr(Str::slug($name, ''), 0, 6)),
            'name' => Str::title($name),
            'category' => fake()->randomElement(['Kejuruan Produktif', 'Muatan Umum']),
            'department_id' => null,
            'target_grade' => fake()->randomElement(['10', '11', '12', 'all']),
            'hours_per_week' => fake()->numberBetween(2, 8),
            'kkm' => fake()->numberBetween(70, 80),
        ];
    }
}
