<?php

namespace Database\Factories;

use App\Models\Candidate;
use App\Models\Competency;
use App\Models\ExamSession;
use App\Models\Score;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Score>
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
            'exam_session_id' => ExamSession::factory(),
            'candidate_id' => Candidate::factory(),
            'competency_id' => Competency::factory(),
            'score' => fake()->randomFloat(2, 0, 20),
            'status' => 'present',
        ];
    }
}
