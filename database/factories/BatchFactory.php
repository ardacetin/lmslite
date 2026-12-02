<?php

namespace Database\Factories;

use App\Models\Batch;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Batch> */
class BatchFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->sentence(3), '.'),
            'description' => fake()->sentence(),
            'start_date' => today()->addWeek(),
            'end_date' => today()->addWeeks(6),
            'timezone' => 'Europe/Istanbul',
            'medium' => 'online',
            'published' => true,
            'allow_self_enrollment' => true,
        ];
    }
}
