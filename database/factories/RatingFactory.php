<?php

namespace Database\Factories;

use App\Models\Rating;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Rating>
 */
class RatingFactory extends Factory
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
            'resource_id' => Resource::factory(),
            'score' => fake()->numberBetween(Rating::MIN_SCORE, Rating::MAX_SCORE),
        ];
    }
}
