<?php

use App\Enums\AssignmentType;
use App\Enums\QuestionType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Program;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Notifications\LmsNotification;
use App\Services\EnrollmentService;
use App\Support\Settings;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

it('builds password reset links from the site address, not from forwarded headers', function () {
    Notification::fake();
    app(Settings::class)->set(['site_url' => 'https://lms.example.test']);
    $user = userWithRole();

    $this->withHeaders(['X-Forwarded-Host' => 'evil.example'])
        ->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $n) use ($user) {
        $url = $n->toMail($user)->actionUrl;

        return str_starts_with($url, 'https://lms.example.test/reset-password/') && ! str_contains($url, 'evil');
    });
});

it('ignores a forged X-Forwarded-Host when building URLs', function () {
    $this->withHeaders(['X-Forwarded-Host' => 'evil.example'])->get(route('login'))
        ->assertOk()->assertDontSee('evil.example');
});

it('only follows notification links back into the site', function () {
    $user = userWithRole();
    $user->notify(new LmsNotification('Test', [], url('/').'.evil.example/phish', 'ri-bell-line'));
    $user->notify(new LmsNotification('Test', [], route('courses.index'), 'ri-bell-line'));
    [$evil, $good] = $user->notifications()->orderBy('created_at')->get()->sortBy(fn ($n) => str_contains($n->data['url'], 'evil') ? 0 : 1)->values()->all();

    $this->actingAs($user)->get(route('notifications.open', $evil->id))->assertRedirect(route('notifications.index'));
    $this->get(route('notifications.open', $good->id))->assertRedirect(route('courses.index'));
});

it('does not complete locked lessons or quiz lessons through the complete button', function () {
    $course = Course::factory()->withLessons(1, 3)->create(['enforce_lesson_completion' => true]);
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));
    [$first, $second, $third] = $course->orderedLessons()->all();

    $this->post(route('lessons.complete', [$course, $third]))->assertForbidden();

    $quiz = Quiz::factory()->create(['course_id' => $course->id]);
    $first->update(['quiz_id' => $quiz->id]);
    $this->post(route('lessons.complete', [$course, $first]))->assertForbidden();

    expect($student->enrollmentFor($course)->progress)->toEqual(0);
});

it('does not let anyone grade their own submission', function () {
    $evaluator = userWithRole('evaluator');
    $course = Course::factory()->withLessons()->create();
    $evaluator->enrollments()->create(['course_id' => $course->id]);
    $assignment = Assignment::create(['title' => 'Ödev', 'question' => 'Yap', 'type' => AssignmentType::Text, 'course_id' => $course->id]);
    $submission = AssignmentSubmission::create(['assignment_id' => $assignment->id, 'user_id' => $evaluator->id, 'answer' => 'Kendi cevabım']);

    $this->actingAs($evaluator)->put(route('studio.assignment-submissions.update', $submission), ['status' => 'Pass'])->assertForbidden();
    expect($submission->fresh()->evaluator_id)->toBeNull();
});

it('lets only moderators issue certificates by hand', function () {
    $evaluator = userWithRole('evaluator');
    $course = Course::factory()->create();

    $this->actingAs($evaluator)->post(route('studio.certificates.store'), ['email' => $evaluator->email, 'course_id' => $course->id])->assertForbidden();
    expect(Certificate::count())->toBe(0);

    $this->actingAs(userWithRole('moderator'))->post(route('studio.certificates.store'), ['email' => $evaluator->email, 'course_id' => $course->id])->assertRedirect();
    expect(Certificate::count())->toBe(1);
});

it('issues batch certificates only for batches that give certificates', function () {
    $instructor = userWithRole('instructor');
    $batch = Batch::factory()->create(['certification' => false, 'seat_count' => null]);
    $batch->instructors()->attach($instructor);
    $student = userWithRole();
    app(EnrollmentService::class)->enrollInBatch($student, $batch, force: true);

    $this->actingAs($instructor)->post(route('studio.batches.certificates', $batch), ['users' => [$student->id]])->assertForbidden();

    $batch->update(['certification' => true]);
    $this->post(route('studio.batches.certificates', $batch), ['users' => [$student->id]])->assertRedirect();
    expect(Certificate::where('batch_id', $batch->id)->count())->toBe(1);
});

it('does not enroll program members in upcoming courses', function () {
    $program = Program::create(['title' => 'Yol', 'published' => true]);
    $open = Course::factory()->create();
    $upcoming = Course::factory()->create(['upcoming' => true]);
    $program->courses()->attach([$open->id => ['position' => 0], $upcoming->id => ['position' => 1]]);
    $student = userWithRole();

    app(EnrollmentService::class)->joinProgram($student, $program);

    expect($student->isEnrolledIn($open))->toBeTrue()->and($student->isEnrolledIn($upcoming))->toBeFalse();
});

it('enforces the quiz time limit on the server', function () {
    $course = Course::factory()->withLessons()->create();
    $quiz = Quiz::factory()->create(['course_id' => $course->id, 'duration_minutes' => 5]);
    $question = Question::create(['question' => 'Başkent?', 'type' => QuestionType::Single, 'marks' => 1]);
    $right = $question->options()->create(['text' => 'Ankara', 'is_correct' => true, 'position' => 0]);
    $quiz->questions()->attach($question->id, ['marks' => 1, 'position' => 0]);
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $course->id]);

    $this->actingAs($student)->get(route('quizzes.attempt', $quiz))->assertOk();
    $this->travel(10)->minutes();
    $this->post(route('quizzes.submit', $quiz), ['answers' => [$question->id => $right->id]])->assertRedirect();

    expect(QuizSubmission::first()->score)->toEqual(0);
});

it('limits sign ups per network', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('register'), ['name' => "Kişi $i", 'email' => "kisi$i@example.test", 'password' => 'Parola-12345', 'password_confirmation' => 'Parola-12345']);
        auth()->logout();
    }

    $this->post(route('register'), ['name' => 'Altıncı', 'email' => 'kisi6@example.test', 'password' => 'Parola-12345', 'password_confirmation' => 'Parola-12345'])
        ->assertSessionHasErrors('email');
});
