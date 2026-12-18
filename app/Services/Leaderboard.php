<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Course;
use App\Models\PointTransaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ranks learners by points, overall or within one course, over a period. Staff, inactive
 * accounts and learners who opted out of leaderboards are left out of the ranking.
 */
class Leaderboard
{
    public const PERIODS = ['week', 'month', 'all'];

    public const SIZE = 20;

    public function __construct(protected ?Course $course = null, protected string $period = 'all') {}

    public static function since(string $period): ?CarbonInterface
    {
        return match ($period) {
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            default => null,
        };
    }

    /**
     * The top learners, ranked; equal totals share a rank.
     *
     * @return Collection<int, object{rank: int, user: User, points: int}>
     */
    public function top(int $limit = self::SIZE): Collection
    {
        $rows = $this->totals()
            ->whereIn('user_id', $this->rankedUsers()->select('id'))
            ->orderByDesc('total')->orderByRaw('MAX(id)')
            ->take($limit)->get();

        $users = User::query()->whereIn('id', $rows->pluck('user_id'))->get()->keyBy('id');
        $rank = 0;
        $previous = null;

        return $rows->values()->map(function ($row, $index) use ($users, &$rank, &$previous) {
            $points = (int) $row->total;
            if ($points !== $previous) {
                $rank = $index + 1;
                $previous = $points;
            }

            return (object) ['rank' => $rank, 'user' => $users[$row->user_id], 'points' => $points];
        });
    }

    /**
     * The viewer's own standing. Learners who opted out still see theirs, ranked among the others.
     *
     * @return object{rank: ?int, points: int}
     */
    public function standing(User $user): object
    {
        $points = (int) $this->transactions()->where('user_id', $user->id)->sum('points');
        if ($points <= 0) {
            return (object) ['rank' => null, 'points' => 0];
        }

        $ahead = DB::query()->fromSub(
            $this->totals()->whereIn('user_id', $this->rankedUsers()->whereKeyNot($user->id)->select('id'))->havingRaw('SUM(points) > ?', [$points]),
            'ahead',
        )->count();

        return (object) ['rank' => $ahead + 1, 'points' => $points];
    }

    /** Admins, moderators, instructors and evaluators do not compete. */
    public static function isRanked(User $user): bool
    {
        return ! $user->isStaff();
    }

    protected function transactions(): Builder
    {
        return PointTransaction::query()
            ->when($this->course, fn ($q) => $q->where('course_id', $this->course->id))
            ->when(self::since($this->period), fn ($q, $since) => $q->where('created_at', '>=', $since));
    }

    protected function totals(): Builder
    {
        return $this->transactions()->selectRaw('user_id, SUM(points) as total')->groupBy('user_id')->havingRaw('SUM(points) > 0');
    }

    protected function rankedUsers(): Builder
    {
        $staff = [Role::Admin->value, Role::Moderator->value, Role::Instructor->value, Role::Evaluator->value];

        return User::query()->where('is_active', true)->where('show_on_leaderboard', true)
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', $staff));
    }
}
