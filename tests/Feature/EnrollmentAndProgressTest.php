<?php

use App\Events\CourseCompleted;
use App\Models\Course;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Event;

it('lets a learner self-enroll and redirects to the first lesson', function () {
    $course = Course::factory()->withLessons(2, 2)->create();
    $student = userWithRole();

    $this->actingAs($student)->post(route('courses.enroll', $course))
        ->assertRedirect(route('lessons.show', [$course, $course->firstLesson()]));

    expect($student->isEnrolledIn($course))->toBeTrue()
        ->and($course->fresh()->enrollments_count)->toBe(1);
});

it('blocks self enrollment for upcoming, draft or batch-only courses', function (array $state) {
    $course = Course::factory()->withLessons()->create($state);

    $this->actingAs(userWithRole())->post(route('courses.enroll', $course))->assertForbidden();
})->with([
    'upcoming' => [['upcoming' => true]],
    'self learning disabled' => [['disable_self_learning' => true]],
    'unpublished' => [['published' => false]],
]);

it('tracks lesson progress and completes the course', function () {
    Event::fake([CourseCompleted::class]);
    $course = Course::factory()->withLessons(1, 2)->create();
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));

    [$first, $second] = $course->orderedLessons()->all();

    // Unlabelled form controls (notes textarea, header search) must render.
    $this->get(route('lessons.show', [$course, $first]))->assertOk()
        ->assertSee('name="note"', false)
        ->assertSee('name="q"', false);

    $this->post(route('lessons.complete', [$course, $first]))->assertRedirect();
    expect(Enrollment::first()->progress)->toEqual(50.0);

    $this->post(route('lessons.complete', [$course, $second]));
    $enrollment = Enrollment::first();
    expect($enrollment->progress)->toEqual(100.0)->and($enrollment->completed_at)->not->toBeNull();
    Event::assertDispatchedTimes(CourseCompleted::class, 1);

    // Undoing a lesson re-opens the course.
    $this->delete(route('lessons.incomplete', [$course, $second]));
    expect(Enrollment::first()->completed_at)->toBeNull();
});

it('enforces sequential lesson order when enabled', function () {
    $course = Course::factory()->withLessons(1, 3)->create(['enforce_lesson_completion' => true]);
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));
    [$first, $second, $third] = $course->orderedLessons()->all();

    $this->get(route('lessons.show', [$course, $third]))->assertRedirect(route('lessons.show', [$course, $first]));

    $this->post(route('lessons.complete', [$course, $first]));
    $this->get(route('lessons.show', [$course, $second]))->assertOk();
    $this->get(route('lessons.show', [$course, $third]))->assertRedirect(route('lessons.show', [$course, $second]));
});

it('only shows preview lessons to visitors who are not enrolled', function () {
    $course = Course::factory()->withLessons(1, 2)->create();
    [$first, $second] = $course->orderedLessons()->all();
    $first->update(['include_in_preview' => true]);

    $this->get(route('lessons.show', [$course, $first]))->assertOk();
    $this->get(route('lessons.show', [$course, $second]))->assertRedirect(route('login'));

    $this->actingAs(userWithRole())->get(route('lessons.show', [$course, $second]))->assertRedirect(route('courses.show', $course));
});

it('hides unpublished courses from learners but not from their instructors', function () {
    $instructor = userWithRole('instructor');
    $course = Course::factory()->draft()->create();
    $course->instructors()->attach($instructor);

    $this->actingAs(userWithRole())->get(route('courses.show', $course))->assertForbidden();
    $this->actingAs($instructor)->get(route('courses.show', $course))->assertOk();
});

it('saves a review and updates the course rating', function () {
    $course = Course::factory()->withLessons()->create();
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));

    $this->post(route('courses.reviews.store', $course), ['rating' => 4, 'review' => 'Güzel'])->assertRedirect();
    expect($course->fresh()->rating)->toEqual(4.0);
});
