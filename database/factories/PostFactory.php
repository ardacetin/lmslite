<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Post> */
class PostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->sentence(5), '.'),
            'excerpt' => fake()->sentence(14),
            'body' => fake()->paragraphs(4, true),
            'tags' => ['haber'],
            'published' => true,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published' => false, 'published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(['published' => true, 'published_at' => now()->addWeek()]);
    }
}
