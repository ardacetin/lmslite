<?php

namespace App\Policies;

use App\Models\Batch;
use App\Models\User;

class BatchPolicy
{
    public function view(?User $user, Batch $batch): bool
    {
        return $batch->published || ($user && ($user->isModerator() || $batch->isInstructor($user) || $batch->hasStudent($user)));
    }

    /** Batch "classroom" content (live links, timetable, assessments) is for members only. */
    public function participate(User $user, Batch $batch): bool
    {
        return $user->isModerator() || $batch->isInstructor($user) || $batch->hasStudent($user);
    }

    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    public function update(User $user, Batch $batch): bool
    {
        return $user->isModerator() || $batch->isInstructor($user);
    }

    public function delete(User $user, Batch $batch): bool
    {
        return $user->isModerator();
    }
}
