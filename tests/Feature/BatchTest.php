<?php

use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;

beforeEach(function () {
    $this->courses = Course::factory()->count(2)->withLessons()->create();
    $this->batch = Batch::factory()->create(['seat_count' => 1]);
    foreach ($this->courses as $i => $course) {
        $this->batch->courses()->attach($course->id, ['position' => $i]);
    }
});

it('enrolls a learner into every batch course', function () {
    $student = userWithRole();
    $this->actingAs($student)->post(route('batches.enroll', $this->batch))->assertRedirect(route('batches.show', $this->batch));

    expect(Enrollment::where('user_id', $student->id)->where('batch_id', $this->batch->id)->count())->toBe(2)
        ->and($student->notifications()->count())->toBe(1);
});

it('respects the seat limit', function () {
    $this->actingAs(userWithRole())->post(route('batches.enroll', $this->batch));

    $this->actingAs(userWithRole())->post(route('batches.enroll', $this->batch))->assertSessionHasErrors('batch');
    expect($this->batch->enrollments()->count())->toBe(1);
});

it('closes enrollment after the deadline', function () {
    $this->batch->update(['last_enrollment_date' => today()->subDay(), 'seat_count' => null]);

    $this->actingAs(userWithRole())->post(route('batches.enroll', $this->batch))->assertSessionHasErrors('batch');
});

it('enrolls existing learners when a course is added to the batch', function () {
    $this->batch->update(['seat_count' => null]);
    $student = userWithRole();
    $this->actingAs($student)->post(route('batches.enroll', $this->batch));

    $instructor = userWithRole('instructor');
    $this->batch->instructors()->attach($instructor);
    $newCourse = Course::factory()->withLessons()->create();
    $newCourse->instructors()->attach($instructor);

    $this->actingAs($instructor)->post(route('studio.batches.courses.attach', $this->batch), ['course_id' => $newCourse->id])->assertRedirect();
    expect($student->isEnrolledIn($newCourse))->toBeTrue();
});

it('does not let a batch instructor pull in another instructor\'s course or quiz', function () {
    $instructor = userWithRole('instructor');
    $this->batch->instructors()->attach($instructor);
    $foreign = Course::factory()->withLessons()->create(['published' => false]);
    $foreignQuiz = Quiz::create(['title' => 'Başkasının sınavı', 'created_by' => userWithRole('instructor')->id]);

    $this->actingAs($instructor)->post(route('studio.batches.courses.attach', $this->batch), ['course_id' => $foreign->id])->assertForbidden();
    $this->post(route('studio.batches.assessments.store', $this->batch), ['assessable_type' => 'quiz', 'assessable_id' => $foreignQuiz->id])->assertForbidden();

    expect($this->batch->courses()->whereKey($foreign->id)->exists())->toBeFalse();
});

it('lets instructors add students in bulk by email', function () {
    $this->batch->update(['seat_count' => null]);
    $instructor = userWithRole('instructor');
    $this->batch->instructors()->attach($instructor);
    [$a, $b] = [userWithRole(), userWithRole()];

    $this->actingAs($instructor)->post(route('studio.batches.students.store', $this->batch), ['emails' => "{$a->email}, {$b->email}\nyok@example.com"])
        ->assertSessionHas('error'); // reports the unknown address

    expect($this->batch->enrollments()->count())->toBe(2);
});

it('keeps classroom tabs private to members and schedules live classes', function () {
    $this->batch->update(['seat_count' => null]);
    $instructor = userWithRole('instructor');
    $this->batch->instructors()->attach($instructor);
    $student = userWithRole();
    $this->actingAs($student)->post(route('batches.enroll', $this->batch));

    $this->actingAs($instructor)->post(route('studio.batches.live-classes.store', $this->batch), [
        'title' => 'Canlı Ders', 'provider' => 'meet', 'join_url' => 'https://meet.google.com/abc',
        'date' => today()->addDay()->toDateString(), 'time' => '20:00', 'duration' => 60,
    ])->assertSessionHasNoErrors();

    $this->actingAs($student)->get(route('batches.show', ['batch' => $this->batch, 'tab' => 'live']))->assertSee('Canlı Ders');
    $this->actingAs(userWithRole())->get(route('batches.show', ['batch' => $this->batch, 'tab' => 'live']))->assertDontSee('Canlı Ders');
});

it('prevents other instructors from managing the batch', function () {
    $this->actingAs(userWithRole('instructor'))->get(route('studio.batches.show', $this->batch))->assertForbidden();
});
