<?php

use App\Models\Course;
use App\Models\CourseReview;

function courseWithReview(): Course
{
    $course = Course::factory()->withLessons()->create();
    $course->instructors()->attach($instructor = userWithRole('instructor'));
    $student = userWithRole();
    $course->enrollments()->create(['user_id' => $student->id]);
    CourseReview::create(['course_id' => $course->id, 'user_id' => $student->id, 'rating' => 5, 'review' => 'Harika bir eğitim']);
    $course->refreshCounters();

    return $course->fresh();
}

it('shows every course detail by default', function () {
    $course = courseWithReview();

    $this->get(route('courses.show', $course))->assertOk()
        ->assertSee($course->instructors->first()->name)
        ->assertSee(trans_choice(':count learner|:count learners', 1))
        ->assertSee('Harika bir eğitim');
});

it('lets the instructor hide the course details and the reviews', function () {
    $course = courseWithReview();
    $instructor = $course->instructors->first();

    $this->actingAs($instructor)->get(route('studio.courses.settings', $course))->assertOk()
        ->assertSee(__('Course page'))->assertSee(__('Learner count'))->assertSee(__('Open to reviews'));

    $this->actingAs($instructor)->put(route('studio.courses.settings.update', $course), [
        'show_instructors' => '0', 'show_lesson_count' => '0', 'show_learner_count' => '0', 'show_rating' => '0',
        'reviews_open' => '1', 'show_reviews' => '0',
    ])->assertSessionHasNoErrors();

    $course->refresh();
    expect($course->show_instructors)->toBeFalse()->and($course->show_rating)->toBeFalse()->and($course->reviews_open)->toBeTrue();

    auth()->logout();
    $this->get(route('courses.show', $course))->assertOk()
        ->assertDontSee(trans_choice(':count learner|:count learners', 1))
        ->assertDontSee('<i class="ri-book-2-line"></i>', false)
        ->assertDontSee('ri-book-2-line text-foreground-icon-tertiary', false)
        ->assertDontSee('<i class="ri-user-line"></i>', false)
        ->assertDontSee('Harika bir eğitim');
    $this->get(route('courses.index'))->assertOk()->assertDontSee('ri-star-fill text-yellow-500', false);
});

it('closes a course to new reviews', function () {
    $course = courseWithReview();
    $course->update(['reviews_open' => false]);
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));

    $this->get(route('courses.show', $course))->assertOk()
        ->assertSee(__('This course is closed to new reviews.'))
        ->assertDontSee(route('courses.reviews.store', $course), false)
        ->assertSee('Harika bir eğitim');

    $this->post(route('courses.reviews.store', $course), ['rating' => 1])->assertForbidden();
    expect(CourseReview::where('course_id', $course->id)->count())->toBe(1);
});

it('hides the reviews card when reviews are closed and hidden', function () {
    $course = courseWithReview();
    $course->update(['reviews_open' => false, 'show_reviews' => false]);

    $this->get(route('courses.show', $course))->assertOk()->assertDontSee(__('Reviews'))->assertDontSee('Harika bir eğitim');
});
