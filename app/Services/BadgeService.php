<?php

namespace App\Services;

use App\Enums\BadgeTrigger;
use App\Models\Badge;
use App\Models\BadgeAssignment;
use App\Models\User;
use App\Notifications\LmsNotification;
use Illuminate\Database\Eloquent\Model;

class BadgeService
{
    public function award(Badge $badge, User $user, ?Model $reference = null, ?User $issuer = null): ?BadgeAssignment
    {
        if (! $badge->enabled) {
            return null;
        }

        $query = BadgeAssignment::query()->where('badge_id', $badge->id)->where('user_id', $user->id);
        if ($badge->grant_only_once && $query->exists()) {
            return null;
        }
        if (! $badge->grant_only_once && $reference && (clone $query)->where('reference_type', $reference->getMorphClass())->where('reference_id', $reference->getKey())->exists()) {
            return null;
        }

        $assignment = BadgeAssignment::query()->create([
            'badge_id' => $badge->id,
            'user_id' => $user->id,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'issued_by' => $issuer?->id,
            'issued_at' => now(),
        ]);

        $user->notify(new LmsNotification(
            'You earned the badge ":badge"',
            ['badge' => $badge->title],
            route('profile.show', $user),
            'ri-medal-line',
        ));

        return $assignment;
    }

    /** Award all enabled badges for a trigger, optionally gated by a count threshold. */
    public function handle(BadgeTrigger $trigger, User $user, ?Model $reference = null, ?int $count = null): void
    {
        $badges = Badge::query()->where('enabled', true)->where('trigger', $trigger)->get();

        foreach ($badges as $badge) {
            if ($badge->threshold && ($count ?? 0) < $badge->threshold) {
                continue;
            }
            $this->award($badge, $user, $reference);
        }
    }
}
