<?php

use App\Enums\QuestionType;
use App\Models\Course;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizSubmission;
use App\Services\QuizGrader;

beforeEach(function () {
    $this->course = Course::factory()->withLessons()->create();
    $this->quiz = Quiz::factory()->create(['course_id' => $this->course->id, 'passing_percentage' => 50]);
    $this->right = [];
    foreach (range(1, 6) as $i) {
        $question = Question::create(['question' => "Havuz sorusu $i", 'type' => QuestionType::Single, 'marks' => 1]);
        $this->right[$question->id] = $question->options()->create(['text' => 'Doğru', 'is_correct' => true, 'position' => 0])->id;
        $question->options()->create(['text' => 'Yanlış', 'is_correct' => false, 'position' => 1]);
        $this->quiz->questions()->attach($question->id, ['marks' => 1, 'position' => $i]);
    }
    $this->student = userWithRole();
    $this->student->enrollments()->create(['course_id' => $this->course->id]);
    $this->instructor = userWithRole('instructor');
    $this->course->instructors()->attach($this->instructor);
});

function submitAttempt(Quiz $quiz, array $right, bool $correct = true)
{
    $attempt = QuizAttempt::query()->open()->latest('id')->firstOrFail();
    $answers = collect($attempt->question_ids)->mapWithKeys(fn ($id) => [$id => $correct ? $right[$id] : null])->all();

    return test()->post(route('quizzes.submit', $quiz), ['answers' => $answers]);
}

it('draws the configured number of questions and grades exactly that set', function () {
    $this->quiz->update(['limit_questions_to' => 3]);
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz))->assertOk();

    $attempt = QuizAttempt::sole();
    expect($attempt->question_ids)->toHaveCount(3)
        ->and(array_diff($attempt->question_ids, array_keys($this->right)))->toBeEmpty();

    submitAttempt($this->quiz, $this->right)->assertRedirect();

    $submission = QuizSubmission::sole();
    expect($submission->score_out_of)->toEqual(3.0)
        ->and($submission->percentage)->toEqual(100.0)
        ->and($submission->answers->pluck('question_id')->all())->toBe($attempt->question_ids)
        ->and($attempt->fresh()->quiz_submission_id)->toBe($submission->id);
});

it('keeps the order the questions were shown in', function () {
    $this->quiz->update(['shuffle_questions' => true]);
    $ids = array_reverse(array_keys($this->right));

    $submission = app(QuizGrader::class)->grade($this->quiz, $this->student, [], $ids);

    expect($submission->answers->pluck('question_id')->all())->toBe($ids);
});

it('draws different questions for different attempts', function () {
    $this->quiz->update(['limit_questions_to' => 2]);
    $grader = app(QuizGrader::class);

    $draws = collect(range(1, 30))->map(fn () => $grader->questionsFor($this->quiz)->pluck('id')->sort()->join(','))->unique();

    expect($draws->count())->toBeGreaterThan(1)
        ->and($grader->questionsFor($this->quiz))->toHaveCount(2);
});

it('resumes the same attempt and clock after a reload', function () {
    $this->freezeSecond();
    $this->quiz->update(['limit_questions_to' => 3, 'duration_minutes' => 5]);
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz))->assertSee('remainingSeconds: 300');
    $first = QuizAttempt::sole()->question_ids;

    $this->travel(2)->minutes();
    $this->get(route('quizzes.attempt', $this->quiz))->assertSee('remainingSeconds: 180');

    expect(QuizAttempt::count())->toBe(1)->and(QuizAttempt::sole()->question_ids)->toBe($first);
    $this->get(route('quizzes.show', $this->quiz))->assertSee(__('Resume quiz'));
});

it('accepts answers sent within the grace period after the deadline', function () {
    $this->quiz->update(['duration_minutes' => 5]);
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz));

    $this->travel(5)->minutes();
    $this->travel(QuizAttempt::GRACE_SECONDS - 10)->seconds();
    submitAttempt($this->quiz, $this->right)->assertRedirect();

    expect(QuizSubmission::sole()->percentage)->toEqual(100.0);
});

it('does not count answers sent after the grace period', function () {
    $this->quiz->update(['duration_minutes' => 5]);
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz));

    $this->travel(5)->minutes();
    $this->travel(QuizAttempt::GRACE_SECONDS + 10)->seconds();
    submitAttempt($this->quiz, $this->right)->assertSessionHas('error', __('Time was up, so the answers of this attempt were not accepted.'));

    expect(QuizSubmission::sole()->score)->toEqual(0.0);
});

it('closes an abandoned timed attempt and counts it', function () {
    $this->quiz->update(['duration_minutes' => 5, 'max_attempts' => 1]);
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz));

    $this->travel(10)->minutes();
    $this->get(route('quizzes.show', $this->quiz))->assertOk()->assertSee(__('No attempts left.'));

    expect(QuizSubmission::sole()->score)->toEqual(0.0)
        ->and(QuizAttempt::query()->open()->count())->toBe(0);
    $this->get(route('quizzes.attempt', $this->quiz))->assertRedirect(route('quizzes.show', $this->quiz));
});

it('grades an attempt only once', function () {
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz));
    submitAttempt($this->quiz, $this->right);

    $this->post(route('quizzes.submit', $this->quiz), ['answers' => []])
        ->assertRedirect(route('quizzes.show', $this->quiz))
        ->assertSessionHas('error', __('Your quiz session has expired. Please start again.'));

    expect(QuizSubmission::count())->toBe(1);
});

it('enforces the attempt limit and shows the attempt count', function () {
    $this->quiz->update(['max_attempts' => 2]);
    $this->actingAs($this->student);

    foreach (range(1, 2) as $i) {
        $this->get(route('quizzes.attempt', $this->quiz))->assertSee(__('Attempt :number of :max', ['number' => $i, 'max' => 2]));
        submitAttempt($this->quiz, $this->right, false);
    }

    $this->get(route('quizzes.attempt', $this->quiz))->assertRedirect(route('quizzes.show', $this->quiz));
    $this->get(route('quizzes.show', $this->quiz))->assertSee(__(':used of :max', ['used' => 2, 'max' => 2]));
    expect(QuizAttempt::count())->toBe(2);
});

it('lets the instructor grant an extra attempt or reset the attempts', function () {
    $this->quiz->update(['max_attempts' => 1]);
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz));
    submitAttempt($this->quiz, $this->right, false);
    expect($this->quiz->canAttempt($this->student))->toBeFalse();

    $this->actingAs($this->instructor)->get(route('studio.quizzes.submissions', $this->quiz))
        ->assertOk()->assertSee(__('Attempts per learner'))->assertSee(__('Extra attempt'));
    $this->post(route('studio.quizzes.attempts.grant', [$this->quiz, $this->student]))->assertRedirect();

    expect($this->quiz->canAttempt($this->student))->toBeTrue()
        ->and($this->quiz->allowedAttempts($this->student))->toBe(2);

    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz))->assertOk();
    submitAttempt($this->quiz, $this->right, false);
    expect($this->quiz->canAttempt($this->student))->toBeFalse();

    $this->actingAs($this->instructor)->delete(route('studio.quizzes.attempts.reset', [$this->quiz, $this->student]))->assertRedirect();

    expect($this->quiz->attemptsBy($this->student))->toBe(0)
        ->and($this->quiz->allowedAttempts($this->student))->toBe(1)
        ->and($this->quiz->canAttempt($this->student))->toBeTrue()
        ->and(QuizSubmission::count())->toBe(2);
});

it('only lets the quiz team change attempt limits', function () {
    $this->quiz->update(['max_attempts' => 1]);
    app(QuizGrader::class)->grade($this->quiz, $this->student, [], array_keys($this->right));
    $evaluator = userWithRole('evaluator');
    $otherInstructor = userWithRole('instructor');

    foreach ([$this->student, $evaluator, $otherInstructor] as $user) {
        $this->actingAs($user)->post(route('studio.quizzes.attempts.grant', [$this->quiz, $this->student]))->assertForbidden();
        $this->actingAs($user)->delete(route('studio.quizzes.attempts.reset', [$this->quiz, $this->student]))->assertForbidden();
    }

    $this->actingAs($evaluator)->get(route('studio.quizzes.submissions', $this->quiz))->assertOk()->assertDontSee(__('Attempts per learner'));
    $this->actingAs($this->instructor)->post(route('studio.quizzes.attempts.grant', [$this->quiz, userWithRole()]))->assertNotFound();
    expect($this->quiz->attemptGrants()->count())->toBe(0);
});

it('shows the instructor the questions the learner got', function () {
    $this->quiz->update(['limit_questions_to' => 2]);
    $this->actingAs($this->student)->get(route('quizzes.attempt', $this->quiz));
    submitAttempt($this->quiz, $this->right);
    $drawn = QuizAttempt::sole()->question_ids;

    $response = $this->actingAs($this->instructor)->get(route('studio.quiz-submissions.show', QuizSubmission::sole()))->assertOk();

    foreach (Question::all() as $question) {
        in_array($question->id, $drawn) ? $response->assertSee($question->question) : $response->assertDontSee($question->question);
    }
});

it('does not let the draw ask for more questions than the quiz has', function () {
    $this->actingAs($this->instructor);
    $data = ['title' => $this->quiz->title, 'course_id' => $this->course->id, 'max_attempts' => 3, 'passing_percentage' => 50, 'duration_minutes' => 10];

    $this->put(route('studio.quizzes.update', $this->quiz), $data + ['limit_questions_to' => 7])->assertSessionHasErrors('limit_questions_to');
    $this->put(route('studio.quizzes.update', $this->quiz), $data + ['limit_questions_to' => 6])->assertSessionHasNoErrors();

    expect($this->quiz->fresh())->limit_questions_to->toBe(6)->duration_minutes->toBe(10)->max_attempts->toBe(3);
});
