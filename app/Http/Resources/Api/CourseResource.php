<?php

namespace App\Http\Resources\Api;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
class CourseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'short_introduction' => $this->short_introduction,
            'status' => $this->status?->value,
            'published' => (bool) $this->published,
            'published_at' => $this->published_at?->toIso8601String(),
            'category' => $this->whenLoaded('category', fn () => $this->category ? ['id' => $this->category->id, 'name' => $this->category->name] : null),
            'tags' => $this->tags ?? [],
            'lessons_count' => (int) $this->lessons_count,
            'enrollments_count' => (int) $this->enrollments_count,
            'url' => route('courses.show', $this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'chapters' => $this->whenLoaded('chapters', fn () => $this->chapters->map(fn ($chapter) => [
                'id' => $chapter->id,
                'title' => $chapter->title,
                'position' => (int) $chapter->position,
                'lessons' => $chapter->lessons->map(fn ($lesson) => [
                    'id' => $lesson->id,
                    'title' => $lesson->title,
                    'slug' => $lesson->slug,
                    'position' => (int) $lesson->position,
                    'quiz_id' => $lesson->quiz_id,
                    'assignment_id' => $lesson->assignment_id,
                ])->values()->all(),
            ])->values()->all()),
        ];
    }

    /** The short form embedded in other resources. */
    public static function summary($course): ?array
    {
        return $course ? ['id' => $course->id, 'title' => $course->title, 'slug' => $course->slug] : null;
    }
}
