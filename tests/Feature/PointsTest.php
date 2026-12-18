<?php

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentType;
use App\Enums\QuestionType;
use App\Events\AssignmentGraded;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\PointTransaction;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Services\PointsService;
use App\Services\ProgressService;
use App\Services\QuizGrader;
use App\Support\Settings;

beforeEach(function () {
    $this->course = Course::factory()->withLessons(1, 2)->create();
    [$this->lesson, $this->lesson2] = $this->course->orderedLessons()->all();
    $this->student = userWithRole();
    $this->student->enrollments()->create(['course_id' => $this->course->id]);
});

function pointsOf(User $user, ?string $reason = null): int
{
    return (int) PointTransaction::query()->where('user_id', $user->id)
        ->when($reason, fn ($q) => $q->where('reason', $reason))->sum('points');
}

/** A quiz with two one-mark questions; answer $correct of them right. */
function takeQuiz(Quiz $quiz, User $user, int $correct): QuizSubmission
{
    if ($quiz->questions()->doesntExist()) {
        foreach ([0, 1] as $i) {
            $question = Question::create(['question' => 'Soru '.$i, 'type' => QuestionType::Single, 'marks' => 1]);
            $question->options()->create(['text' => 'Doğru', 'is_correct' => true, 'position' => 0]);
            $question->options()->create(['text' => 'Yanlış', 'is_correct' => false, 'position' => 1]);
            $quiz->questions()->attach($question->id, ['marks' => 1, 'position' => $i]);
        }
    }
    $questions = $quiz->questions()->with('options')->get();
    $answers = $questions->values()->mapWithKeys(fn ($q, $i) => [$q->id => $q->options->firstWhere('is_correct', $i < $correct)->id])->all();

    return app(QuizGrader::class)->grade($quiz, $user, $answers, $questions->pluck('id')->all());
}

function gradeAssignment(Assignment $assignment, User $user, AssignmentStatus $status): AssignmentSubmission
{
    $submission = AssignmentSubmission::query()->updateOrCreate(
        ['assignment_id' => $assignment->id, 'user_id' => $user->id],
        ['answer' => 'Cevap', 'status' => $status, 'graded_at' => now()],
    );
    AssignmentGraded::dispatch($submission);

    return $submission;
}

it('awards points for a completed lesson only once, even after marking it incomplete again', function () {
    $this->actingAs($this->student)->post(route('lessons.complete', [$this->course, $this->lesson]))->assertRedirect();
    expect(pointsOf($this->student, PointsService::LESSON_COMPLETED))->toBe(10);

    $this->delete(route('lessons.incomplete', [$this->course, $this->lesson]));
    $this->post(route('lessons.complete', [$this->course, $this->lesson]));
    $this->post(route('lessons.complete', [$this->course, $this->lesson]));

    expect(pointsOf($this->student, PointsService::LESSON_COMPLETED))->toBe(10)
        ->and(PointTransaction::query()->where('reason', PointsService::LESSON_COMPLETED)->count())->toBe(1)
        ->and(PointTransaction::first()->course_id)->toBe($this->course->id);
});

it('awards points for completing a course once', function () {
    $progress = app(ProgressService::class);
    $progress->markComplete($this->student, $this->lesson);
    $progress->markComplete($this->student, $this->lesson2);

    expect(pointsOf($this->student, PointsService::COURSE_COMPLETED))->toBe(100)
        ->and(pointsOf($this->student))->toBe(120);

    $progress->markIncomplete($this->student, $this->lesson2);
    $progress->markComplete($this->student, $this->lesson2);
    expect(pointsOf($this->student))->toBe(120);
});

it('awards points for a passed quiz and a bonus for a high score, once per quiz', function () {
    $quiz = Quiz::factory()->create(['course_id' => $this->course->id, 'passing_percentage' => 50]);

    takeQuiz($quiz, $this->student, 0);
    expect(pointsOf($this->student))->toBe(0);

    takeQuiz($quiz, $this->student, 1); // 50%: passed, no bonus
    expect(pointsOf($this->student, PointsService::QUIZ_PASSED))->toBe(20)
        ->and(pointsOf($this->student, PointsService::QUIZ_HIGH_SCORE))->toBe(0);

    takeQuiz($quiz, $this->student, 2); // 100%: bonus, but the pass is not paid again
    takeQuiz($quiz, $this->student, 2);
    expect(pointsOf($this->student, PointsService::QUIZ_PASSED))->toBe(20)
        ->and(pointsOf($this->student, PointsService::QUIZ_HIGH_SCORE))->toBe(10);
});

it('awards points for a passed assignment once and nothing for a failed one', function () {
    $assignment = Assignment::create(['title' => 'Ödev', 'question' => 'Yaz', 'type' => AssignmentType::Text, 'course_id' => $this->course->id]);

    gradeAssignment($assignment, $this->student, AssignmentStatus::Fail);
    expect(pointsOf($this->student))->toBe(0);

    gradeAssignment($assignment, $this->student, AssignmentStatus::Pass);
    gradeAssignment($assignment, $this->student, AssignmentStatus::Pass);
    expect(pointsOf($this->student, PointsService::ASSIGNMENT_PASSED))->toBe(20);
});

it('uses the point values from the settings', function () {
    app(Settings::class)->set(['points_lesson_completed' => 7, 'points_course_completed' => 0]);

    $progress = app(ProgressService::class);
    $progress->markComplete($this->student, $this->lesson);
    $progress->markComplete($this->student, $this->lesson2);

    expect(pointsOf($this->student))->toBe(14)
        ->and(PointTransaction::query()->where('reason', PointsService::COURSE_COMPLETED)->exists())->toBeFalse();
});

it('lets admins change the point values and switch points off', function () {
    $admin = userWithRole('admin');

    $this->actingAs($admin)->get(route('studio.settings.edit'))->assertOk()->assertSee(__('Enable points and leaderboard'));
    $this->put(route('studio.settings.update'), [
        'site_name' => 'LMSLite', 'default_locale' => 'tr',
        'points_enabled' => '0', 'points_lesson_completed' => 15, 'points_quiz_passed' => 25,
        'points_quiz_high_score' => 5, 'points_assignment_passed' => 30, 'points_course_completed' => 200,
    ])->assertSessionHasNoErrors();

    expect(setting('points_enabled'))->toBeFalse()
        ->and((int) setting('points_lesson_completed'))->toBe(15)
        ->and((int) setting('points_course_completed'))->toBe(200);

    $this->put(route('studio.settings.update'), ['site_name' => 'LMSLite', 'default_locale' => 'tr', 'points_quiz_passed' => -5])
        ->assertSessionHasErrors('points_quiz_passed');
});

it('awards nothing and hides the points when switched off', function () {
    app(Settings::class)->set(['points_enabled' => false]);

    app(ProgressService::class)->markComplete($this->student, $this->lesson);
    expect(PointTransaction::count())->toBe(0);

    $this->actingAs($this->student)->get(route('leaderboard'))->assertNotFound();
    $this->get(route('courses.leaderboard', $this->course))->assertNotFound();
    $this->get(route('dashboard'))->assertOk()->assertDontSee(__('Your points'))->assertDontSee(route('leaderboard'));
    $this->get(route('settings.profile'))->assertDontSee(__('Show me on leaderboards'));
    $this->artisan('lms:backfill-points')->assertSuccessful();
    expect(PointTransaction::count())->toBe(0);
});

it('shows the points and recent activity on the dashboard', function () {
    app(ProgressService::class)->markComplete($this->student, $this->lesson);

    $this->actingAs($this->student)->get(route('dashboard'))->assertOk()
        ->assertSee(__('Your points'))->assertSee(__('Lesson completed'))->assertSee($this->lesson->title)->assertSee('+10');
});

function earn(User $user, int $points, ?Course $course = null, $at = null): void
{
    static $subject = 0;
    PointTransaction::create([
        'user_id' => $user->id, 'course_id' => $course?->id, 'points' => $points, 'reason' => 'lesson_completed',
        'subject_type' => 'lesson', 'subject_id' => 100000 + ++$subject, 'created_at' => $at ?? now(),
    ]);
}

it('orders the leaderboard by points and filters by period', function () {
    $this->travelTo(now()->startOfMonth()->addDays(14)->setTime(12, 0)); // mid-month, never across a month edge
    $ayse = userWithRole();
    $ayse->update(['name' => 'Ayşe Yılmaz']);
    $mehmet = userWithRole();
    $mehmet->update(['name' => 'Mehmet Kaya']);

    earn($ayse, 50, at: now()->subMonths(2));
    earn($mehmet, 30);
    earn($this->student, 40, at: now()->subDays(8)); // this month, not this week

    $this->actingAs($this->student)->get(route('leaderboard'))->assertOk()
        ->assertSeeInOrder(['Ayşe Yılmaz', $this->student->name, 'Mehmet Kaya']);

    $month = $this->get(route('leaderboard', ['period' => 'month']))->assertOk();
    $month->assertSeeInOrder([$this->student->name, 'Mehmet Kaya']);
    expect($month->viewData('rows')->pluck('user.name')->all())->toBe([$this->student->name, 'Mehmet Kaya']);

    $week = $this->get(route('leaderboard', ['period' => 'week']));
    expect($week->viewData('rows')->pluck('user.name')->all())->toBe(['Mehmet Kaya'])
        ->and($week->viewData('standing')->rank)->toBeNull();
});

it('shows the viewer their rank even outside the top 20, and never emails', function () {
    $others = collect(range(1, 21))->map(fn ($i) => tap(userWithRole(), fn ($user) => earn($user, 100 + $i)));
    earn($this->student, 5);

    $response = $this->actingAs($this->student)->get(route('leaderboard'))->assertOk();
    expect($response->viewData('rows'))->toHaveCount(20)
        ->and($response->viewData('standing')->rank)->toBe(22)
        ->and($response->viewData('standing')->points)->toBe(5);
    $response->assertSee(__('Your rank'))->assertSee('#22')->assertSee($others->last()->name);
    $others->each(fn ($user) => $response->assertDontSee($user->email));
});

it('gives equal totals the same rank', function () {
    $other = userWithRole();
    earn($other, 30);
    earn($this->student, 30);

    $rows = $this->actingAs($this->student)->get(route('leaderboard'))->viewData('rows');
    expect($rows->pluck('rank')->all())->toBe([1, 1]);
});

it('hides learners who opted out from others but still shows them their points', function () {
    $other = userWithRole();
    earn($other, 10);
    earn($this->student, 50);

    $this->actingAs($this->student)->put(route('settings.profile.update'), [
        'name' => $this->student->name, 'username' => $this->student->username, 'email' => $this->student->email,
        'locale' => 'tr', 'show_on_leaderboard' => '0',
    ])->assertSessionHasNoErrors();
    expect($this->student->fresh()->show_on_leaderboard)->toBeFalse();

    $mine = $this->get(route('leaderboard'));
    expect($mine->viewData('rows')->pluck('user.id')->all())->toBe([$other->id])
        ->and($mine->viewData('standing')->rank)->toBe(1)
        ->and($mine->viewData('standing')->points)->toBe(50);
    $mine->assertSee(__('Others do not see you here.'));

    $this->actingAs($other)->get(route('leaderboard'))->assertDontSee($this->student->name);
});

it('leaves staff out of the leaderboards', function () {
    $instructor = userWithRole('instructor');
    earn($instructor, 500);
    earn($this->student, 10);

    $response = $this->actingAs($instructor)->get(route('leaderboard'))->assertOk();
    expect($response->viewData('rows')->pluck('user.id')->all())->toBe([$this->student->id])
        ->and($response->viewData('standing'))->toBeNull();
    $response->assertDontSee(__('Your rank'));
});

it('limits the course leaderboard to its learners and course team', function () {
    $other = Course::factory()->create();
    $classmate = userWithRole();
    $classmate->enrollments()->create(['course_id' => $this->course->id]);
    earn($classmate, 40, $this->course);
    earn($this->student, 20, $this->course);
    earn($this->student, 90, $other);

    $response = $this->actingAs($this->student)->get(route('courses.leaderboard', $this->course))->assertOk();
    expect($response->viewData('rows')->pluck('points')->all())->toBe([40, 20])
        ->and($response->viewData('standing')->rank)->toBe(2);
    $this->get(route('courses.show', $this->course))->assertSee(route('courses.leaderboard', $this->course));

    $instructor = userWithRole('instructor');
    $this->course->instructors()->attach($instructor);
    $this->actingAs($instructor)->get(route('courses.leaderboard', $this->course))->assertOk();
    $this->actingAs(userWithRole('instructor'))->get(route('courses.leaderboard', $this->course))->assertForbidden();
    $this->actingAs(userWithRole())->get(route('courses.leaderboard', $this->course))->assertForbidden();

    auth()->logout();
    $this->get(route('courses.leaderboard', $this->course))->assertRedirect(route('login'));
    $this->get(route('leaderboard'))->assertRedirect(route('login'));
});

it('backfills points for past progress idempotently', function () {
    app(Settings::class)->set(['points_enabled' => false]);
    $quiz = Quiz::factory()->create(['course_id' => $this->course->id, 'passing_percentage' => 50]);
    $assignment = Assignment::create(['title' => 'Ödev', 'question' => 'Yaz', 'type' => AssignmentType::Text, 'course_id' => $this->course->id]);

    $progress = app(ProgressService::class);
    $progress->markComplete($this->student, $this->lesson);
    $progress->markComplete($this->student, $this->lesson2);
    takeQuiz($quiz, $this->student, 2);
    takeQuiz($quiz, $this->student, 2);
    gradeAssignment($assignment, $this->student, AssignmentStatus::Pass);
    $completedAt = Enrollment::first()->completed_at;
    expect(PointTransaction::count())->toBe(0)->and(LessonProgress::count())->toBe(2);

    app(Settings::class)->set(['points_enabled' => true]);
    $this->artisan('lms:backfill-points')->expectsOutputToContain('6 point entries added')->assertSuccessful();
    $this->artisan('lms:backfill-points')->expectsOutputToContain('0 point entries added')->assertSuccessful();

    expect(pointsOf($this->student))->toBe(10 + 10 + 100 + 20 + 10 + 20)
        ->and(PointTransaction::where('reason', PointsService::COURSE_COMPLETED)->first()->created_at->equalTo($completedAt))->toBeTrue();
});

it('backfills only once with the post-deploy option', function () {
    app(ProgressService::class)->markComplete($this->student, $this->lesson);
    PointTransaction::query()->delete();

    $this->artisan('lms:backfill-points', ['--once' => true])->expectsOutputToContain('1 point entries added')->assertSuccessful();
    expect(pointsOf($this->student))->toBe(10)->and(setting('points_backfilled'))->toBeTrue();

    PointTransaction::query()->delete();
    $this->artisan('lms:backfill-points', ['--once' => true])->expectsOutputToContain('already backfilled')->assertSuccessful();
    expect(PointTransaction::count())->toBe(0);
});
