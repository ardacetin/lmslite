<?php

namespace App\Policies;

use App\Models\Question;
use App\Models\User;

class QuestionPolicy
{
    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    public function update(User $user, Question $question): bool
    {
        return $user->isModerator() || $question->created_by === $user->id;
    }

    public function delete(User $user, Question $question): bool
    {
        return $this->update($user, $question);
    }
}
