<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function view(?User $user, Post $post): bool
    {
        return $post->isLive() || ($user?->isModerator() ?? false);
    }

    public function create(User $user): bool
    {
        return $user->isModerator();
    }

    public function update(User $user, Post $post): bool
    {
        return $user->isModerator();
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->isModerator();
    }
}
