<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Score>
 */
class ScoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_session_id' => \App\Models\ExamSession::factory(),
            'candidate_id' => \App\Models\Candidate::factory(),
            'competency_id' => \App\Models\Competency::factory(),
            'score' => fake()->randomFloat(2, 0, 20),
            'status' => 'present',
        ];
    }
}
