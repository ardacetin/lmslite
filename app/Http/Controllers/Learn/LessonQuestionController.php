<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonQuestion;
use App\Models\LessonQuestionReply;
use App\Models\User;
use App\Notifications\LmsNotification;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/** Questions and answers under a lesson. Bodies are plain text; replies are one level deep. */
class LessonQuestionController extends Controller
{
    public function __construct(protected ProgressService $progress) {}

    public function store(Request $request, Course $course, Lesson $lesson)
    {
        $user = $request->user();
        abort_unless($this->canTakePart($user, $lesson), 403);
        $data = $this->validated($request);

        $question = LessonQuestion::create($data + [
            'course_id' => $course->id,
            'lesson_id' => $lesson->id,
            'user_id' => $user->id,
            'from_team' => $user->can('update', $course),
        ]);

        Notification::send($course->instructors()->whereKeyNot($user->id)->get(), new LmsNotification(
            ':name asked a question in ":lesson"',
            ['name' => $user->name, 'lesson' => $lesson->title],
            $question->url(),
            'ri-question-answer-line',
        ));

        return $this->backTo($question, __('Your question has been posted.'));
    }

    public function update(Request $request, LessonQuestion $question)
    {
        abort_unless($question->user_id === $request->user()->id && $this->canTakePart($request->user(), $question->lesson), 403);
        $question->update($this->validated($request));

        return $this->backTo($question, __('Your post has been saved.'));
    }

    public function destroy(Request $request, LessonQuestion $question)
    {
        abort_unless($this->canRemove($request->user(), $question->user_id, $question), 403);
        $question->delete();

        return back()->with('success', __('The question has been deleted.'));
    }

    /** The course team marks a question as resolved, or opens it again. */
    public function resolve(Request $request, LessonQuestion $question)
    {
        $this->authorize('update', $question->course);
        $question->update(['resolved_at' => $question->resolved_at ? null : now()]);

        return $this->backTo($question, $question->resolved_at ? __('Question marked as resolved.') : __('Question opened again.'));
    }

    public function reply(Request $request, LessonQuestion $question)
    {
        $user = $request->user();
        abort_unless($this->canTakePart($user, $question->lesson), 403);
        $data = $this->validated($request);

        $question->replies()->create($data + ['user_id' => $user->id, 'from_team' => $user->can('update', $question->course)]);

        if ($question->user_id !== $user->id) {
            $question->user->notify(new LmsNotification(
                ':name replied to your question in ":lesson"',
                ['name' => $user->name, 'lesson' => $question->lesson->title],
                $question->url(),
                'ri-reply-line',
            ));
        }

        return $this->backTo($question, __('Your reply has been posted.'));
    }

    public function updateReply(Request $request, LessonQuestionReply $reply)
    {
        abort_unless($reply->user_id === $request->user()->id && $this->canTakePart($request->user(), $reply->question->lesson), 403);
        $reply->update($this->validated($request));

        return $this->backTo($reply->question, __('Your post has been saved.'));
    }

    public function destroyReply(Request $request, LessonQuestionReply $reply)
    {
        abort_unless($this->canRemove($request->user(), $reply->user_id, $reply->question), 403);
        $reply->delete();

        return $this->backTo($reply->question, __('The reply has been deleted.'));
    }

    /** The course team and enrolled learners who can open the lesson, while the course takes questions. */
    protected function canTakePart(User $user, Lesson $lesson): bool
    {
        return $user->can('discuss', $lesson->course)
            && $this->progress->canView($user, $lesson)
            && ! $this->progress->isLocked($user, $lesson);
    }

    /** Authors remove their own posts; the course team and moderators remove any post. */
    protected function canRemove(User $user, int $authorId, LessonQuestion $question): bool
    {
        return $user->can('update', $question->course)
            || ($authorId === $user->id && $this->canTakePart($user, $question->lesson));
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:'.LessonQuestion::MAX_LENGTH]]);

        return ['body' => trim($data['body'])];
    }

    /** Back to the page the post was made from (the lesson or the studio list), at the thread. */
    protected function backTo(LessonQuestion $question, string $message)
    {
        return redirect()->to(strtok(url()->previous(), '#').'#question-'.$question->id)->with('success', $message);
    }
}
