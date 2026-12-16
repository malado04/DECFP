<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ExamSession>
 */
class ExamSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => \App\Models\Exam::factory(),
            'centre_id' => \App\Models\Centre::factory(),
            'name' => 'Session '.fake()->unique()->numberBetween(1, 99999),
            'academic_year' => '2025-2026',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'type' => 'normale',
        ];
    }
}
