<?php

use App\Enums\CourseStatus;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Program;
use App\Models\Question;

it('restricts the studio to staff', function () {
    $this->get(route('studio.courses.index'))->assertRedirect(route('login'));
    $this->actingAs(userWithRole())->get(route('studio.courses.index'))->assertForbidden();
});

it('lets an instructor create a course, build the curriculum and submit it for review', function () {
    $instructor = userWithRole('instructor');
    $moderator = userWithRole('moderator');
    $this->actingAs($instructor);

    $this->post(route('studio.courses.store'), ['title' => 'Yeni Kurs', 'short_introduction' => 'Kısa', 'tags' => 'php, web'])->assertRedirect();
    $course = Course::where('title', 'Yeni Kurs')->first();
    expect($course->slug)->toBe('yeni-kurs')
        ->and($course->tags)->toBe(['php', 'web'])
        ->and($course->isInstructor($instructor))->toBeTrue()
        ->and($course->published)->toBeFalse();

    $this->post(route('studio.chapters.store', $course), ['title' => 'Bölüm 1']);
    $chapter = Chapter::first();
    $this->post(route('studio.lessons.store', $chapter), ['title' => 'Giriş', 'body' => '# Merhaba', 'include_in_preview' => 1]);
    $this->post(route('studio.lessons.store', $chapter), ['title' => 'Devam']);
    expect($course->fresh()->lessons_count)->toBe(2);

    // Reorder: move the second lesson first.
    [$a, $b] = Lesson::orderBy('position')->pluck('id')->all();
    $this->postJson(route('studio.courses.curriculum.reorder', $course), ['chapters' => [['id' => $chapter->id, 'lessons' => [$b, $a]]]])->assertOk();
    expect($course->orderedLessons()->pluck('id')->all())->toBe([$b, $a]);

    // Instructors cannot publish themselves.
    $this->post(route('studio.courses.publish', $course))->assertForbidden();
    $this->post(route('studio.courses.submit-review', $course))->assertRedirect();
    expect($course->fresh()->status)->toBe(CourseStatus::UnderReview)
        ->and($moderator->notifications()->count())->toBe(1);

    $this->actingAs($moderator)->post(route('studio.courses.publish', $course))->assertRedirect();
    expect($course->fresh()->published)->toBeTrue();
});

it('prevents instructors from editing courses they do not teach', function () {
    $course = Course::factory()->create();
    $this->actingAs(userWithRole('instructor'));

    $this->get(route('studio.courses.edit', $course))->assertForbidden();
    $this->put(route('studio.courses.update', $course), ['title' => 'Hack'])->assertForbidden();
});

it('creates questions with validation of correct options', function () {
    $this->actingAs(userWithRole('instructor'));

    $this->post(route('studio.questions.store'), [
        'question' => 'Soru?', 'type' => 'single', 'marks' => 1,
        'options' => [['text' => 'A', 'is_correct' => 1], ['text' => 'B', 'is_correct' => 1]],
    ])->assertSessionHasErrors('options');

    $this->post(route('studio.questions.store'), [
        'question' => 'Soru?', 'type' => 'single', 'marks' => 1,
        'options' => [['text' => 'A', 'is_correct' => 1], ['text' => 'B', 'is_correct' => 0], ['text' => '', 'is_correct' => 0]],
    ])->assertSessionHasNoErrors();

    expect(Question::first()->options)->toHaveCount(2);
});

it('enforces course order inside programs', function () {
    $program = Program::create(['title' => 'Yol', 'published' => true, 'enforce_course_order' => true]);
    [$first, $second] = Course::factory()->count(2)->withLessons(1, 1)->create();
    $program->courses()->attach([$first->id => ['position' => 0], $second->id => ['position' => 1]]);
    $student = userWithRole();

    $this->actingAs($student)->post(route('programs.join', $program))->assertRedirect();
    expect($student->isEnrolledIn($first))->toBeTrue()->and($student->isEnrolledIn($second))->toBeTrue();

    $this->get(route('programs.show', $program))->assertOk()->assertSee(__('Locked'));
});

it('lets admins manage roles and site settings', function () {
    $admin = userWithRole('admin');
    $user = userWithRole();
    $this->actingAs($admin);

    $this->put(route('studio.users.update', $user), ['roles' => ['instructor', 'student'], 'is_active' => 1])->assertRedirect();
    expect($user->fresh()->hasRole('instructor'))->toBeTrue();

    $this->put(route('studio.settings.update'), [
        'site_name' => 'Akademi', 'default_locale' => 'en', 'allow_signup' => 0, 'allow_guest_access' => 1,
        'show_batches' => 1, 'show_programs' => 0, 'show_certificates' => 1,
    ])->assertRedirect();
    expect(setting('site_name'))->toBe('Akademi')->and(setting('allow_signup'))->toBeFalse();

    auth()->logout();
    $this->get(route('register'))->assertNotFound();
    $this->get(route('programs.index'))->assertNotFound();
});

it('logs out deactivated users', function () {
    $user = userWithRole();
    $user->update(['is_active' => false]);

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
});
