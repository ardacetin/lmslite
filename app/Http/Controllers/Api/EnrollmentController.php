<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\ApiError;
use App\Http\Resources\Api\EnrollmentResource;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;

class EnrollmentController extends ApiController
{
    public function index(Request $request, Course $course)
    {
        [$filters, $perPage] = $this->listQuery($request, [
            'completed' => ['sometimes', 'boolean'],
        ]);

        $enrollments = $course->enrollments()->with('user', 'course')
            ->when(array_key_exists('completed', $filters), fn ($q) => $request->boolean('completed') ? $q->whereNotNull('completed_at') : $q->whereNull('completed_at'))
            ->orderBy('id')
            ->paginate($perPage)->withQueryString();

        return EnrollmentResource::collection($enrollments);
    }

    /** Enroll a user by `user_id` or `email`. Enrolling someone who is already enrolled returns the existing enrollment. */
    public function store(Request $request, Course $course, EnrollmentService $enrollments)
    {
        $data = $request->validate([
            'user_id' => ['required_without:email', 'prohibits:email', 'integer', 'exists:users,id'],
            'email' => ['required_without:user_id', 'email', 'exists:users,email'],
        ]);

        $user = isset($data['user_id'])
            ? User::query()->findOrFail($data['user_id'])
            : User::query()->where('email', mb_strtolower(trim($data['email'])))->firstOrFail();

        $enrollment = $enrollments->enroll($user, $course);

        return (new EnrollmentResource($enrollment->fresh()->load('user', 'course')))
            ->response()->setStatusCode($enrollment->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Course $course, User $user, EnrollmentService $enrollments)
    {
        if (! Enrollment::query()->where('course_id', $course->id)->where('user_id', $user->id)->exists()) {
            return ApiError::make(404, 'not_found', 'The user is not enrolled in this course.');
        }
        $enrollments->unenroll($user, $course);

        return response()->noContent();
    }
}
