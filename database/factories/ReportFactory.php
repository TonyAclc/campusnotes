<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * Define the model's default state: an open report.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'resource_id' => Resource::factory(),
            'reason' => fake()->randomElement(array_keys(config('campusnotes.report_reasons'))),
            'details' => fake()->sentence(10),
            'status' => Report::STATUS_OPEN,
        ];
    }

    /**
     * A report an administrator has already resolved.
     */
    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Report::STATUS_RESOLVED,
            'reviewed_at' => now(),
        ]);
    }
}
