<?php

namespace App\Policies;

use App\Models\Assignment;
use App\Models\User;

class AssignmentPolicy
{
    public function create(User $user): bool
    {
        return $user->isInstructor();
    }

    public function update(User $user, Assignment $assignment): bool
    {
        return $assignment->isEditableBy($user);
    }

    public function delete(User $user, Assignment $assignment): bool
    {
        return $assignment->isEditableBy($user);
    }

    public function grade(User $user, Assignment $assignment): bool
    {
        return $assignment->isEditableBy($user) || $user->isEvaluator();
    }
}
