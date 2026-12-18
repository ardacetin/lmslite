<?php

namespace App\Http\Controllers\Learn;

use App\Enums\CertificateRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Certificate;
use App\Models\CertificateRequest;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Lesson;
use App\Services\EnrollmentService;
use App\Services\EvaluationService;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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
        $course->load(['instructors', 'category', 'chapters.lessons', 'relatedCourses' => fn ($q) => $q->published(), 'reviews.user', 'evaluator', 'prerequisites']);
        // The curriculum checks each lesson's release; give it its course and chapter so that does not query.
        $course->chapters->each(fn ($chapter) => $chapter->lessons->each(fn ($l) => $l->setRelation('course', $course)->setRelation('chapter', $chapter)));

        $enrollment = $user?->enrollmentFor($course);
        $completed = $progress->completedLessonIds($user, $course);
        $missingPrerequisites = $enrollment ? collect() : $enrollments->missingPrerequisites($user, $course);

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
            'opensAt' => fn (Lesson $lesson) => $progress->availableAt($user, $lesson, $enrollment ?? false),
            'missingPrerequisites' => $missingPrerequisites,
            'prerequisiteProgress' => $user && $missingPrerequisites->isNotEmpty()
                ? $user->enrollments()->whereIn('course_id', $missingPrerequisites->pluck('id'))->pluck('progress', 'course_id')
                : collect(),
            'announcements' => $user?->can('viewAnnouncements', $course) ? $course->announcements()->with('author')->take(3)->get() : null,
        ]);
    }

    public function enroll(Request $request, Course $course, EnrollmentService $enrollments, ProgressService $progress)
    {
        if ($enrollments->missingPrerequisites($request->user(), $course)->isNotEmpty()) {
            return redirect()->route('courses.show', $course)->with('error', __('Complete the prerequisite courses first.'));
        }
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

    /** Star rating and written review are separate: each is accepted only while the course is open to it. */
    public function review(Request $request, Course $course)
    {
        abort_unless($request->user()->isEnrolledIn($course), 403);
        abort_unless($course->ratings_open || $course->reviews_open, 403, __('This course is closed to ratings and reviews.'));

        $data = $request->validate([
            'rating' => $course->ratings_open ? ['nullable', 'integer', 'between:1,5'] : ['prohibited'],
            'review' => $course->reviews_open ? ['nullable', 'string', 'max:2000'] : ['prohibited'],
        ]);

        $key = ['course_id' => $course->id, 'user_id' => $request->user()->id];
        $existing = CourseReview::where($key)->first();
        $values = [];
        if ($course->ratings_open && filled($data['rating'] ?? null)) {
            $values['rating'] = (int) $data['rating'];
        }
        if ($course->reviews_open) {
            $values['review'] = filled($data['review'] ?? null) ? trim($data['review']) : null;
        }

        $rating = $values['rating'] ?? $existing?->rating;
        $review = array_key_exists('review', $values) ? $values['review'] : $existing?->review;
        if ($rating === null && blank($review)) {
            throw ValidationException::withMessages([
                $course->ratings_open ? 'rating' : 'review' => $course->ratings_open && $course->reviews_open
                    ? __('Choose a star rating or write a review.')
                    : ($course->ratings_open ? __('Choose a star rating.') : __('Write your review.')),
            ]);
        }

        CourseReview::updateOrCreate($key, $values);
        $course->refreshCounters();

        return back()->with('success', __('Thanks for your review!'));
    }
}
