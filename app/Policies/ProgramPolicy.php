<?php

namespace App\Policies;

use App\Models\Program;
use App\Models\User;

class ProgramPolicy
{
    public function view(?User $user, Program $program): bool
    {
        return $program->published || ($user && $user->isModerator());
    }

    public function create(User $user): bool
    {
        return $user->isModerator();
    }

    public function update(User $user, Program $program): bool
    {
        return $user->isModerator();
    }

    public function delete(User $user, Program $program): bool
    {
        return $user->isModerator();
    }
}
