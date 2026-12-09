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
        'ratings_open' => '1', 'reviews_open' => '1', 'show_reviews' => '0',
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

it('closes a course to written reviews but keeps star ratings open', function () {
    $course = courseWithReview();
    $course->update(['reviews_open' => false]);
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));

    $this->get(route('courses.show', $course))->assertOk()
        ->assertSee(route('courses.reviews.store', $course), false)
        ->assertSee(__('Submit rating'))
        ->assertDontSee('name="review"', false)
        ->assertSee('Harika bir eğitim');

    $this->post(route('courses.reviews.store', $course), ['rating' => 3, 'review' => 'Yorum'])->assertSessionHasErrors('review');
    $this->post(route('courses.reviews.store', $course), ['rating' => 3])->assertSessionHasNoErrors();

    $mine = CourseReview::where(['course_id' => $course->id, 'user_id' => $student->id])->first();
    expect($mine->rating)->toBe(3)->and($mine->review)->toBeNull()->and($course->fresh()->rating)->toEqual(4.0);
});

it('closes a course to star ratings but keeps written reviews open', function () {
    $course = courseWithReview();
    $course->update(['ratings_open' => false]);
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));

    $this->get(route('courses.show', $course))->assertOk()
        ->assertSee('name="review"', false)
        ->assertDontSee('name="rating"', false);

    $this->post(route('courses.reviews.store', $course), ['rating' => 1])->assertSessionHasErrors('rating');
    $this->post(route('courses.reviews.store', $course), ['review' => 'Yıldızsız bir yorum'])->assertSessionHasNoErrors();

    $mine = CourseReview::where(['course_id' => $course->id, 'user_id' => $student->id])->first();
    expect($mine->rating)->toBeNull()->and($mine->review)->toBe('Yıldızsız bir yorum')->and($course->fresh()->rating)->toEqual(5.0);
    $this->get(route('courses.show', $course))->assertSee('Yıldızsız bir yorum');
});

it('needs a star or a review', function () {
    $course = courseWithReview();
    $this->actingAs($student = userWithRole())->post(route('courses.enroll', $course));

    $this->post(route('courses.reviews.store', $course), ['rating' => '', 'review' => ''])->assertSessionHasErrors('rating');
    expect(CourseReview::where('user_id', $student->id)->exists())->toBeFalse();
});

it('closes a course to both ratings and reviews', function () {
    $course = courseWithReview();
    $course->update(['ratings_open' => false, 'reviews_open' => false]);
    $student = userWithRole();
    $this->actingAs($student)->post(route('courses.enroll', $course));

    $this->get(route('courses.show', $course))->assertOk()
        ->assertSee(__('This course is closed to new ratings and reviews.'))
        ->assertDontSee(route('courses.reviews.store', $course), false)
        ->assertSee('Harika bir eğitim');

    $this->post(route('courses.reviews.store', $course), ['rating' => 1])->assertForbidden();
    expect(CourseReview::where('course_id', $course->id)->count())->toBe(1);
});

it('hides the reviews card when everything is closed and hidden', function () {
    $course = courseWithReview();
    $course->update(['ratings_open' => false, 'reviews_open' => false, 'show_reviews' => false]);

    $this->get(route('courses.show', $course))->assertOk()->assertDontSee(__('Reviews'))->assertDontSee('Harika bir eğitim');
});

it('does not show visitors an empty reviews card when reviews are hidden', function () {
    $course = Course::factory()->create(['show_reviews' => false, 'ratings_open' => true, 'reviews_open' => true]);

    $this->get(route('courses.show', $course))->assertOk()->assertDontSee(__('Reviews'));
});
