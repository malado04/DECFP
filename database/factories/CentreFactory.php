<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Centre>
 */
class CentreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('CT-###??')),
            'name' => 'Centre '.fake()->city(),
            'region' => fake()->randomElement(['Dakar', 'Thiès', 'Saint Louis']),
            'contact_email' => fake()->safeEmail(),
            'active' => true,
        ];
    }
}
