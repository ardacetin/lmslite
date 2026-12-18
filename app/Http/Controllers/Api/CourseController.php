<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\Api\CourseResource;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends ApiController
{
    public function index(Request $request)
    {
        [$filters, $perPage] = $this->listQuery($request, [
            'published' => ['sometimes', 'boolean'],
        ]);

        $courses = Course::query()->with('category')
            ->when(array_key_exists('published', $filters), fn ($q) => $q->where('published', $request->boolean('published')))
            ->orderBy('id')
            ->paginate($perPage)->withQueryString();

        return CourseResource::collection($courses);
    }

    /** The course with its outline: chapters and their lessons in order. */
    public function show(Course $course)
    {
        return new CourseResource($course->load(['category', 'chapters.lessons' => fn ($q) => $q->orderBy('position')->orderBy('id')]));
    }
}
