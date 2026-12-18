<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class LessonQuestionController extends Controller
{
    /** The course's lesson questions: open questions without an answer from the team come first. */
    public function index(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $status = $request->query('status');

        $questions = $course->lessonQuestions()->withAnswered()->with('user', 'lesson', 'replies.user')
            ->when($status === 'unanswered', fn ($q) => $q->unanswered())
            ->when($status === 'resolved', fn ($q) => $q->whereNotNull('resolved_at'))
            ->orderByRaw('case when resolved_at is null then 0 else 1 end')
            ->orderBy('answered')
            ->latest()->latest('id')
            ->paginate(20)->withQueryString();

        return view('studio.lesson-questions.index', [
            'course' => $course,
            'questions' => $questions,
            'unanswered' => $course->lessonQuestions()->unanswered()->count(),
        ]);
    }
}
