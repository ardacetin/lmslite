<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $quiz->isEditableBy($user);
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $quiz->isEditableBy($user);
    }

    /** Review submissions (open-ended grading). */
    public function review(User $user, Quiz $quiz): bool
    {
        return $quiz->isEditableBy($user) || $user->isEvaluator();
    }
}
