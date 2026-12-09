<?php

namespace Database\Factories;

use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentProfile>
 */
class StudentProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'gender' => fake()->randomElement(['L', 'P']),
            'parent_name' => fake()->name(),
            'parent_relation' => fake()->randomElement(['Ayah Kandung', 'Ibu Kandung', 'Wali']),
            'parent_phone' => fake()->numerify('08##########'),
            'address' => fake()->address(),
            'document_status' => 'Lengkap',
        ];
    }
}
