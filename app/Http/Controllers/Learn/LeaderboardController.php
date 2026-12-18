<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\Leaderboard;
use App\Services\PointsService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(PointsService::enabled(), 404);

        return $this->render($request, null);
    }

    /** A course's own leaderboard: for its learners and its course team only. */
    public function course(Request $request, Course $course)
    {
        abort_unless(PointsService::enabled(), 404);
        $user = $request->user();
        abort_unless($user->isEnrolledIn($course) || $user->can('update', $course), 403);

        return $this->render($request, $course);
    }

    protected function render(Request $request, ?Course $course)
    {
        $period = in_array($request->query('period'), Leaderboard::PERIODS, true) ? $request->query('period') : 'all';
        $board = new Leaderboard($course, $period);
        $user = $request->user();

        return view('learn.leaderboard', [
            'course' => $course,
            'period' => $period,
            'rows' => $board->top(),
            'standing' => Leaderboard::isRanked($user) ? $board->standing($user) : null,
        ]);
    }
}
