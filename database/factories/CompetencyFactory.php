<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Competency>
 */
class CompetencyFactory extends Factory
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
            'code' => strtoupper(fake()->unique()->bothify('C-###')),
            'title' => fake()->words(3, true),
            'max_score' => 20,
            'coefficient' => 1,
            'round' => 1,
            'order' => 1,
        ];
    }
}
