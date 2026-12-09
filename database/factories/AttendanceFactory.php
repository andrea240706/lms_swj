<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'rombel_id' => Rombel::factory(),
            'student_id' => User::factory(),
            'date' => now()->toDateString(),
            'status' => fake()->randomElement(['Hadir', 'Hadir', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Terlambat']),
            'note' => null,
            'recorded_by' => null,
        ];
    }
}
