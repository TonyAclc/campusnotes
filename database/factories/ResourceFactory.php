<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<\App\Models\Resource>
 */
class ResourceFactory extends Factory
{
    /**
     * Define the model's default state: a PDF whose path points at the uploads directory.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Course::factory(),
            'title' => Str::ucfirst(fake()->words(4, true)),
            'kind' => fake()->randomElement(array_keys(config('campusnotes.kinds'))),
            'description' => fake()->sentence(16),
            'file_path' => config('campusnotes.uploads.directory').'/'.Str::random(40).'.pdf',
            'file_name' => Str::slug(fake()->words(3, true)).'.pdf',
            'file_type' => 'PDF',
            'mime_type' => 'application/pdf',
            'file_size' => fake()->numberBetween(20_000, 4_000_000),
        ];
    }

    /**
     * A Word document, which can be downloaded but not previewed inline.
     */
    public function docx(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_path' => config('campusnotes.uploads.directory').'/'.Str::random(40).'.docx',
            'file_name' => Str::slug(fake()->words(3, true)).'.docx',
            'file_type' => 'DOCX',
            'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    /**
     * A PNG image, which is previewed inline as an image.
     */
    public function png(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_path' => config('campusnotes.uploads.directory').'/'.Str::random(40).'.png',
            'file_name' => Str::slug(fake()->words(3, true)).'.png',
            'file_type' => 'PNG',
            'mime_type' => 'image/png',
        ]);
    }

    /**
     * A note an administrator has hidden while they review it.
     */
    public function underReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Resource::STATUS_UNDER_REVIEW,
        ]);
    }

    /**
     * A note an administrator has taken down.
     */
    public function removed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Resource::STATUS_REMOVED,
        ]);
    }
}
