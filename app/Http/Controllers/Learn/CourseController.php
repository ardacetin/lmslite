<?php

namespace App\Http\Controllers\Learn;

use App\Enums\CertificateRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\CertificateRequest;
use App\Models\Course;
use App\Models\CourseReview;
use App\Services\EnrollmentService;
use App\Services\EvaluationService;
use App\Services\ProgressService;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab', 'all');

        $query = Course::query()->with('instructors', 'category');

        match ($tab) {
            'enrolled' => $user ? $query->whereHas('enrollments', fn ($q) => $q->where('user_id', $user->id)) : $query->whereRaw('1 = 0'),
            'created' => $user ? $query->whereHas('instructors', fn ($q) => $q->whereKey($user->id)) : $query->whereRaw('1 = 0'),
            'upcoming' => $query->published()->where('upcoming', true),
            default => $query->published()->where('upcoming', false),
        };

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('short_introduction', 'like', "%{$search}%"));
        }
        if ($category = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $category));
        }

        $courses = $query->orderByDesc('featured')->latest('published_at')->latest()->paginate(12)->withQueryString();

        $progress = $user
            ? $user->enrollments()->whereIn('course_id', $courses->pluck('id'))->pluck('progress', 'course_id')
            : collect();

        return view('learn.courses.index', [
            'courses' => $courses,
            'categories' => Category::orderBy('name')->get(),
            'tab' => $tab,
            'progress' => $progress,
        ]);
    }

    public function show(Request $request, Course $course, ProgressService $progress, EnrollmentService $enrollments, EvaluationService $evaluations)
    {
        $this->authorize('view', $course);

        $user = $request->user();
        $course->load(['instructors', 'category', 'chapters.lessons', 'relatedCourses' => fn ($q) => $q->published(), 'reviews.user', 'evaluator']);

        $enrollment = $user?->enrollmentFor($course);
        $completed = $progress->completedLessonIds($user, $course);

        return view('learn.courses.show', [
            'course' => $course,
            'enrollment' => $enrollment,
            'completed' => $completed,
            'resume' => $enrollment ? $progress->resumeLesson($user, $course) : $course->firstLesson(),
            'canEnroll' => ! $enrollment && $enrollments->canSelfEnroll($user, $course),
            'canEdit' => $user?->can('update', $course) ?? false,
            'myReview' => $user ? $course->reviews->firstWhere('user_id', $user->id) : null,
            'certificate' => $user ? Certificate::where('user_id', $user->id)->where('course_id', $course->id)->first() : null,
            'canRequestEvaluation' => $user ? $evaluations->canRequest($user, $course) : false,
            'upcomingRequest' => $user ? CertificateRequest::where('user_id', $user->id)->where('course_id', $course->id)->where('status', CertificateRequestStatus::Upcoming)->first() : null,
            'batches' => $course->batches()->published()->where('end_date', '>=', today())->get(),
        ]);
    }

    public function enroll(Request $request, Course $course, EnrollmentService $enrollments, ProgressService $progress)
    {
        abort_unless($enrollments->canSelfEnroll($request->user(), $course), 403, __('Self enrollment is not available for this course.'));

        $enrollments->enroll($request->user(), $course);
        $first = $progress->resumeLesson($request->user(), $course);

        return $first
            ? redirect()->route('lessons.show', [$course, $first])->with('success', __('You are now enrolled. Happy learning!'))
            : back()->with('success', __('You are now enrolled. Happy learning!'));
    }

    public function unenroll(Request $request, Course $course, EnrollmentService $enrollments)
    {
        $enrollments->unenroll($request->user(), $course);

        return redirect()->route('courses.show', $course)->with('success', __('You have left the course.'));
    }

    public function review(Request $request, Course $course)
    {
        abort_unless($request->user()->isEnrolledIn($course), 403);
        abort_unless($course->reviews_open, 403, __('This course is closed to reviews.'));

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:2000'],
        ]);

        CourseReview::updateOrCreate(['course_id' => $course->id, 'user_id' => $request->user()->id], $data);
        $course->refreshCounters();

        return back()->with('success', __('Thanks for your review!'));
    }
}
