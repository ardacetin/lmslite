<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonNote;
use App\Models\LessonQuestion;
use App\Models\PackageAttempt;
use App\Services\PackageTracker;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function __construct(protected ProgressService $progress) {}

    public function resume(Request $request, Course $course)
    {
        $this->authorize('view', $course);
        $lesson = $this->progress->resumeLesson($request->user(), $course);

        return $lesson
            ? redirect()->route('lessons.show', [$course, $lesson])
            : redirect()->route('courses.show', $course)->with('error', __('This course has no lessons yet.'));
    }

    public function show(Request $request, Course $course, Lesson $lesson)
    {
        $user = $request->user();

        if (! $this->progress->canView($user, $lesson)) {
            if (! $user) {
                return redirect()->guest(route('login'));
            }

            return redirect()->route('courses.show', $course)->with('error', __('Enroll in the course to access this lesson.'));
        }

        $course->load('chapters.lessons', 'instructors');
        // The sidebar checks the lock per lesson; give each lesson its course and chapter so that does not query.
        $course->chapters->each(fn ($chapter) => $chapter->lessons->each(fn ($l) => $l->setRelation('course', $course)->setRelation('chapter', $chapter)));
        $chapters = $course->chapters->keyBy('id');
        $ordered = $course->orderedLessons()->each(fn ($l) => $l->setRelation('course', $course)->setRelation('chapter', $chapters[$l->chapter_id]));
        $completed = $this->progress->completedLessonIds($user, $course);
        $enrollment = $user?->enrollmentFor($course);

        // Not released yet: say when it opens instead of refusing.
        if ($opensAt = $this->progress->availableAt($user, $lesson, $enrollment ?? false)) {
            return response()->view('learn.lessons.scheduled', ['course' => $course, 'lesson' => $lesson, 'opensAt' => $opensAt]);
        }

        if ($this->progress->isLocked($user, $lesson, $ordered, $completed, $enrollment ?? false)) {
            $next = $ordered->first(fn ($l) => ! $completed->contains($l->id));

            return redirect()->route('lessons.show', [$course, $next])->with('error', __('Complete the previous lessons first.'));
        }

        if ($enrollment) {
            $this->progress->setCurrentLesson($user, $lesson);
        }

        $index = $ordered->search(fn ($l) => $l->id === $lesson->id);
        $lesson->load('quiz', 'assignment', 'package');
        $packageAttempt = $user && $lesson->package
            ? PackageAttempt::query()->where('content_package_id', $lesson->package->id)->where('user_id', $user->id)->first()
            : null;

        $canDiscuss = $user?->can('discuss', $course) ?? false;

        return view('learn.lessons.show', [
            'course' => $course,
            'lesson' => $lesson,
            'enrollment' => $enrollment,
            'completed' => $completed,
            'ordered' => $ordered,
            'previous' => $index > 0 ? $ordered[$index - 1] : null,
            'next' => $ordered[$index + 1] ?? null,
            'isComplete' => $completed->contains($lesson->id),
            'isInstructor' => $user && ($user->isModerator() || $course->isInstructor($user)),
            'note' => $user ? LessonNote::where('user_id', $user->id)->where('lesson_id', $lesson->id)->value('note') : null,
            'assignmentSubmission' => $user && $lesson->assignment ? AssignmentSubmission::where('assignment_id', $lesson->assignment_id)->where('user_id', $user->id)->first() : null,
            'quizSubmissions' => $user && $lesson->quiz ? $lesson->quiz->submissions()->where('user_id', $user->id)->latest()->get() : collect(),
            'locked' => fn (Lesson $l) => $this->progress->isLocked($user, $l, $ordered, $completed, $enrollment ?? false),
            'opensAt' => fn (Lesson $l) => $this->progress->availableAt($user, $l, $enrollment ?? false),
            'packageAttempt' => $packageAttempt,
            'scormData' => $lesson->package?->isScorm() ? app(PackageTracker::class)->scormData($lesson->package, $user, $packageAttempt) : null,
            'canDiscuss' => $canDiscuss,
            'questions' => $canDiscuss
                ? LessonQuestion::query()->where('lesson_id', $lesson->id)->with('user', 'replies.user')->latest()->latest('id')->paginate(15, pageName: 'questions')
                : null,
        ]);
    }

    /** Lesson attachments are private files; only users who may view the lesson can download them. */
    public function attachment(Request $request, Course $course, Lesson $lesson)
    {
        $user = $request->user();
        abort_unless($lesson->attachment_path && $this->progress->canView($user, $lesson), $user ? 403 : 404);
        abort_if($this->progress->isLocked($user, $lesson), 403);

        $disk = Storage::disk($lesson->attachmentDisk());
        abort_unless($disk->exists($lesson->attachment_path), 404);

        return $disk->download($lesson->attachment_path, $lesson->attachment_name ?: basename($lesson->attachment_path));
    }

    public function complete(Request $request, Course $course, Lesson $lesson)
    {
        abort_unless($this->progress->canView($request->user(), $lesson) && $request->user()->isEnrolledIn($course), 403);
        abort_if($this->progress->isLocked($request->user(), $lesson), 403);
        // Quiz and assignment lessons are completed by submitting the quiz or the assignment.
        abort_if($lesson->quiz_id || $lesson->assignment_id, 403);
        // So are lessons whose SCORM / H5P package reports completion.
        abort_if($lesson->package?->auto_complete, 403);

        $this->progress->markComplete($request->user(), $lesson);

        $ordered = $course->orderedLessons();
        $index = $ordered->search(fn ($l) => $l->id === $lesson->id);
        $next = $ordered[$index + 1] ?? null;

        if ($request->boolean('next') && $next && ! $this->progress->isLocked($request->user(), $next, $ordered)) {
            return redirect()->route('lessons.show', [$course, $next]);
        }

        return back()->with('success', __('Lesson marked as complete.'));
    }

    public function incomplete(Request $request, Course $course, Lesson $lesson)
    {
        $this->progress->markIncomplete($request->user(), $lesson);

        return back();
    }

    public function note(Request $request, Course $course, Lesson $lesson)
    {
        abort_unless($this->progress->canView($request->user(), $lesson), 403);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:10000']]);

        if (blank($data['note'] ?? null)) {
            LessonNote::where('user_id', $request->user()->id)->where('lesson_id', $lesson->id)->delete();
        } else {
            LessonNote::updateOrCreate(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id], ['note' => $data['note']]);
        }

        return back()->with('success', __('Note saved.'));
    }
}
