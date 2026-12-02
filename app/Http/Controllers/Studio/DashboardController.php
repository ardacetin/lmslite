<?php

namespace App\Http\Controllers\Studio;

use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\QuizSubmission;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $from = Carbon::today()->subDays(29);

        // Daily enrollment / signup counts for the last 30 days (DB-agnostic grouping in PHP).
        $days = collect(range(0, 29))->map(fn ($i) => $from->copy()->addDays($i)->toDateString());
        $daily = fn ($rows) => $days->map(fn ($d) => $rows->get($d, 0))->values();
        $enrollments = Enrollment::where('created_at', '>=', $from)->get(['created_at'])->countBy(fn ($e) => $e->created_at->toDateString());
        $signups = User::where('created_at', '>=', $from)->get(['created_at'])->countBy(fn ($u) => $u->created_at->toDateString());

        $topCourses = Course::published()->orderByDesc('enrollments_count')->take(8)->get(['id', 'title', 'slug', 'enrollments_count']);
        $completion = Enrollment::query()->whereIn('course_id', $topCourses->pluck('id'))
            ->selectRaw('course_id, count(*) as total, sum(case when completed_at is not null then 1 else 0 end) as done')
            ->groupBy('course_id')->get()->keyBy('course_id');

        return view('studio.dashboard', [
            'stats' => [
                'users' => User::count(),
                'courses' => Course::published()->count(),
                'enrollments' => Enrollment::count(),
                'completions' => Enrollment::whereNotNull('completed_at')->count(),
                'certificates' => Certificate::count(),
                'batches' => Batch::published()->where('end_date', '>=', today())->count(),
            ],
            'pending' => [
                'review' => Course::where('status', CourseStatus::UnderReview)->count(),
                'assignments' => AssignmentSubmission::where('status', 'not_graded')->count(),
                'quizzes' => QuizSubmission::where('status', 'pending_review')->count(),
            ],
            'chart' => [
                'labels' => $days->map(fn ($d) => Carbon::parse($d)->translatedFormat('d M'))->values(),
                'enrollments' => $daily($enrollments),
                'signups' => $daily($signups),
            ],
            'topCourses' => $topCourses->map(fn ($c) => [
                'course' => $c,
                'rate' => ($t = $completion[$c->id]->total ?? 0) ? round(($completion[$c->id]->done ?? 0) / $t * 100) : 0,
            ]),
            'recentUsers' => User::latest()->take(6)->get(),
        ]);
    }
}
