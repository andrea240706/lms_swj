<?php

namespace Database\Factories;

use App\Models\CounselingLog;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CounselingLog>
 */
class CounselingLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => User::factory(),
            'rombel_id' => Rombel::factory(),
            'date' => now()->toDateString(),
            'type' => fake()->randomElement(['Kehadiran', 'Akademik', 'Prestasi', 'Perilaku']),
            'note' => fake()->sentence(),
            'action' => fake()->sentence(),
            'recorded_by' => null,
        ];
    }
}
