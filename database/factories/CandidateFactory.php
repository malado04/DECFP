<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Candidate>
 */
class CandidateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'sex' => fake()->randomElement(['M', 'F']),
            'birthdate' => fake()->date('Y-m-d', '-18 years'),
            'registration_number' => strtoupper(fake()->unique()->bothify('REG-#####')),
            'status' => 'inscrit',
            'exam_session_id' => \App\Models\ExamSession::factory(),
            'centre_id' => fn (array $a) => \App\Models\ExamSession::find($a['exam_session_id'])->centre_id,
            'exam_id' => fn (array $a) => \App\Models\ExamSession::find($a['exam_session_id'])->exam_id,
        ];
    }
}
