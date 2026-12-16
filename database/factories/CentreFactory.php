<?php

namespace Database\Factories;

use App\Models\Centre;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Centre>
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
