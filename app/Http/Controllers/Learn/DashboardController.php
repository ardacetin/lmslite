<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\LiveClass;
use App\Services\PointsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, PointsService $points)
    {
        $user = $request->user();

        $enrollments = $user->enrollments()->with(['course.instructors', 'currentLesson'])
            ->whereHas('course')->latest('updated_at')->get();

        $liveClasses = LiveClass::query()
            ->whereIn('batch_id', $user->batchEnrollments()->select('batch_id'))
            ->where('starts_at', '>=', now()->subHours(3))
            ->with('batch')->orderBy('starts_at')->take(5)->get();

        return view('learn.dashboard', [
            'inProgress' => $enrollments->whereNull('completed_at')->values(),
            'completed' => $enrollments->whereNotNull('completed_at')->values(),
            'liveClasses' => $liveClasses,
            'batches' => $user->batches()->where('end_date', '>=', today())->orderBy('start_date')->get(),
            'certificatesCount' => $user->certificates()->count(),
            'badges' => $user->badgeAssignments()->with('badge')->latest('issued_at')->take(6)->get(),
            'points' => PointsService::enabled() ? $points->total($user) : null,
            'pointActivity' => PointsService::enabled() ? $points->recent($user) : collect(),
        ]);
    }
}
