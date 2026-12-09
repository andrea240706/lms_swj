<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teaching_assignment_id' => TeachingAssignment::factory(),
            'day' => fake()->randomElement(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat']),
            'time_slot' => 'Jam 1 - 3 (07:15 - 09:30)',
            'start_time' => '07:15:00',
            'end_time' => '09:30:00',
            'room' => fake()->bothify('Ruang ##'),
            'status' => 'Terjadwal',
        ];
    }
}
