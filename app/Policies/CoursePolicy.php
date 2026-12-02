<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

class CoursePolicy
{
    public function view(?User $user, Course $course): bool
    {
        return $course->published || ($user && ($user->isModerator() || $course->isInstructor($user)));
    }

    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    public function update(User $user, Course $course): bool
    {
        return $user->isModerator() || $course->isInstructor($user);
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->isModerator() || ($course->isInstructor($user) && ! $course->published);
    }

    public function publish(User $user, Course $course): bool
    {
        return $user->isModerator();
    }

    public function manageStudents(User $user, Course $course): bool
    {
        return $this->update($user, $course);
    }
}
