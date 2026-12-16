<?php

namespace Database\Factories;

use App\Models\Centre;
use App\Models\Exam;
use App\Models\ExamSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamSession>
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
            'exam_id' => Exam::factory(),
            'centre_id' => Centre::factory(),
            'name' => 'Session '.fake()->unique()->numberBetween(1, 99999),
            'academic_year' => '2025-2026',
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->toDateString(),
            'type' => 'normale',
        ];
    }
}
