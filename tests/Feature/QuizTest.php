<?php

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Services\QuizGrader;

function makeQuestion(QuestionType $type, array $options = [], int $marks = 1): Question
{
    $q = Question::create(['question' => 'Q '.$type->value, 'type' => $type, 'marks' => $marks]);
    foreach ($options as $i => [$text, $correct]) {
        $q->options()->create(['text' => $text, 'is_correct' => $correct, 'position' => $i]);
    }

    return $q->load('options');
}

beforeEach(function () {
    $this->course = Course::factory()->withLessons()->create();
    $this->quiz = Quiz::factory()->create(['course_id' => $this->course->id, 'passing_percentage' => 50]);
    $this->single = makeQuestion(QuestionType::Single, [['A', true], ['B', false]]);
    $this->multiple = makeQuestion(QuestionType::Multiple, [['A', true], ['B', true], ['C', false]]);
    $this->input = makeQuestion(QuestionType::UserInput, [['Ankara', true]]);
    foreach ([$this->single, $this->multiple, $this->input] as $i => $q) {
        $this->quiz->questions()->attach($q->id, ['marks' => 2, 'position' => $i]);
    }
    $this->student = userWithRole();
    $this->student->enrollments()->create(['course_id' => $this->course->id]);
});

it('grades single, multiple and short answer questions', function () {
    $answers = [
        $this->single->id => $this->single->options[0]->id,
        $this->multiple->id => [$this->multiple->options[0]->id, $this->multiple->options[1]->id],
        $this->input->id => '  ankara ',
    ];

    $submission = app(QuizGrader::class)->grade($this->quiz, $this->student, $answers, $this->quiz->questions->pluck('id')->all());

    expect($submission->score)->toEqual(6.0)
        ->and($submission->score_out_of)->toEqual(6.0)
        ->and($submission->percentage)->toEqual(100.0)
        ->and($submission->passed)->toBeTrue();
});

it('marks partially chosen multiple choice as wrong and applies negative marking', function () {
    $this->quiz->update(['negative_marking' => true, 'marks_to_cut' => 1]);

    $answers = [
        $this->single->id => $this->single->options[0]->id,                 // +2
        $this->multiple->id => [$this->multiple->options[0]->id],            // wrong: -1
        $this->input->id => '',                                              // unanswered: 0
    ];

    $submission = app(QuizGrader::class)->grade($this->quiz, $this->student, $answers, $this->quiz->questions->pluck('id')->all());

    expect($submission->score)->toEqual(1.0)
        ->and($submission->passed)->toBeFalse();
});

it('puts open ended answers into review and recomputes after grading', function () {
    $open = makeQuestion(QuestionType::OpenEnded);
    $this->quiz->questions()->attach($open->id, ['marks' => 4, 'position' => 9]);

    $answers = [$this->single->id => $this->single->options[0]->id, $open->id => 'Bir açıklama'];
    $submission = app(QuizGrader::class)->grade($this->quiz, $this->student, $answers, [$this->single->id, $open->id]);

    expect($submission->status->value)->toBe('pending_review')->and($submission->passed)->toBeFalse();

    $openAnswer = $submission->answers()->where('question_id', $open->id)->first();
    $instructor = userWithRole('instructor');
    $this->course->instructors()->attach($instructor);

    $this->actingAs($instructor)->put(route('studio.quiz-submissions.update', $submission), [
        'reviews' => [$openAnswer->id => ['marks' => 3, 'feedback' => 'İyi']],
    ])->assertRedirect();

    $submission->refresh();
    expect($submission->status->value)->toBe('graded')
        ->and($submission->score)->toEqual(5.0)
        ->and($submission->passed)->toBeTrue();
});

it('runs a full attempt over http and respects max attempts', function () {
    $this->quiz->update(['max_attempts' => 1]);
    $this->actingAs($this->student);

    $this->get(route('quizzes.attempt', $this->quiz))->assertOk()->assertSee('Q single');
    $this->post(route('quizzes.submit', $this->quiz), ['answers' => [$this->single->id => $this->single->options[0]->id]])
        ->assertRedirect();

    expect(QuizSubmission::count())->toBe(1);
    $this->get(route('quizzes.attempt', $this->quiz))->assertRedirect(route('quizzes.show', $this->quiz));
});

it('does not allow learners outside the course to take the quiz', function () {
    $this->actingAs(userWithRole())->get(route('quizzes.attempt', $this->quiz))->assertForbidden();
});

it('completes the lesson that embeds the quiz once attempted', function () {
    $lesson = $this->course->firstLesson();
    $lesson->update(['quiz_id' => $this->quiz->id]);

    app(QuizGrader::class)->grade($this->quiz, $this->student, [], $this->quiz->questions->pluck('id')->all());

    expect($lesson->isCompletedBy($this->student))->toBeTrue();
});
