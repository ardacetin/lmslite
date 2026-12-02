<?php

namespace Database\Factories;

use App\Enums\CourseStatus;
use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Course> */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->sentence(4), '.'),
            'short_introduction' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'status' => CourseStatus::Approved,
            'published' => true,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['published' => false, 'status' => CourseStatus::Draft, 'published_at' => null]);
    }

    /** Create with $chapters chapters × $lessons lessons each. */
    public function withLessons(int $chapters = 2, int $lessons = 2): static
    {
        return $this->afterCreating(function (Course $course) use ($chapters, $lessons) {
            for ($c = 0; $c < $chapters; $c++) {
                $chapter = $course->chapters()->create(['title' => 'Chapter '.($c + 1), 'position' => $c]);
                for ($l = 0; $l < $lessons; $l++) {
                    $chapter->lessons()->create([
                        'course_id' => $course->id,
                        'title' => 'Lesson '.($c + 1).'.'.($l + 1),
                        'body' => fake()->paragraph(),
                        'position' => $l,
                    ]);
                }
            }
            $course->refreshCounters();
        });
    }
}
