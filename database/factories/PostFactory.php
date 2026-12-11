<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(random_int(5, 9)),
            'body' => implode("\n\n", fake()->paragraphs(random_int(3, 6))),
            'status' => PostStatus::Draft,
        ];
    }

    /**
     * Indicate that the post is published, with a summary.
     */
    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Published,
            'excerpt' => fake()->sentence(random_int(15, 25)),
        ]);
    }
}
