<?php

namespace App\Policies;

use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function view(?User $user, Certificate $certificate): bool
    {
        return $certificate->published || ($user && ($user->id === $certificate->user_id || $user->isModerator() || $user->isEvaluator()));
    }

    public function create(User $user): bool
    {
        return $user->isModerator() || $user->isEvaluator() || $user->isInstructor();
    }

    public function update(User $user, Certificate $certificate): bool
    {
        return $user->isModerator() || $user->isEvaluator();
    }

    public function delete(User $user, Certificate $certificate): bool
    {
        return $user->isModerator();
    }
}
