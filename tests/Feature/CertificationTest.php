<?php

use App\Enums\BadgeTrigger;
use App\Models\Badge;
use App\Models\Certificate;
use App\Models\CertificateRequest;
use App\Models\Course;
use App\Services\EvaluationService;
use App\Services\ProgressService;

function completeCourse($user, Course $course): void
{
    $user->enrollments()->firstOrCreate(['course_id' => $course->id]);
    foreach ($course->orderedLessons() as $lesson) {
        app(ProgressService::class)->markComplete($user, $lesson);
    }
}

it('issues a certificate automatically when a course is completed', function () {
    $course = Course::factory()->withLessons(1, 2)->create(['enable_certification' => true]);
    $student = userWithRole();

    completeCourse($student, $course);

    $certificate = Certificate::first();
    expect($certificate)->not->toBeNull()->and($certificate->user_id)->toBe($student->id);

    // Public verification page and PDF.
    $this->get(route('certificates.show', $certificate))->assertOk()->assertSee($student->name);
    $this->get(route('certificates.pdf', $certificate))->assertOk();
});

it('does not issue a certificate without certification or when evaluation is required', function () {
    $plain = Course::factory()->withLessons()->create();
    $evaluated = Course::factory()->withLessons()->create(['enable_certification' => true, 'evaluation_required' => true]);
    $student = userWithRole();

    completeCourse($student, $plain);
    completeCourse($student, $evaluated);

    expect(Certificate::count())->toBe(0);
});

it('hides unpublished certificates from the public', function () {
    $certificate = Certificate::create(['user_id' => userWithRole()->id, 'published' => false]);

    $this->get(route('certificates.show', $certificate))->assertForbidden();
});

it('books an evaluation slot and issues the certificate on pass', function () {
    $evaluator = userWithRole('evaluator');
    $evaluator->evaluatorSchedules()->create(['day' => today()->addDay()->isoWeekday(), 'start_time' => '10:00', 'end_time' => '10:30']);
    $course = Course::factory()->withLessons()->create(['enable_certification' => true, 'evaluation_required' => true, 'evaluator_id' => $evaluator->id]);
    $student = userWithRole();

    // Not completed yet → cannot request.
    $student->enrollments()->create(['course_id' => $course->id]);
    $this->actingAs($student)->get(route('evaluations.create', $course))->assertForbidden();

    completeCourse($student, $course);
    $this->get(route('evaluations.create', $course))->assertOk()->assertSee('10:00');

    $slot = today()->addDay()->toDateString().'|10:00';
    $this->post(route('evaluations.store', $course), ['slot' => $slot])->assertRedirect(route('courses.show', $course));
    $request = CertificateRequest::first();
    expect($request->status->value)->toBe('upcoming');

    // The slot is now taken.
    expect(app(EvaluationService::class)->availableSlots($evaluator)->pluck('date'))->not->toContain(today()->addDay()->toDateString());

    $this->actingAs($evaluator)->put(route('studio.evaluations.update', $request), ['status' => 'pass', 'rating' => 5, 'summary' => 'Başarılı'])
        ->assertRedirect();

    expect($request->fresh()->status->value)->toBe('completed')
        ->and(Certificate::where('user_id', $student->id)->where('course_id', $course->id)->exists())->toBeTrue();
});

it('awards badges for triggers and thresholds', function () {
    Badge::create(['title' => 'İlk Ders', 'trigger' => BadgeTrigger::LessonsCompleted, 'threshold' => 1]);
    Badge::create(['title' => 'Üç Ders', 'trigger' => BadgeTrigger::LessonsCompleted, 'threshold' => 3]);
    Badge::create(['title' => 'Bitirici', 'trigger' => BadgeTrigger::CourseCompleted]);

    $course = Course::factory()->withLessons(1, 2)->create();
    $student = userWithRole();
    completeCourse($student, $course);

    expect($student->badgeAssignments()->with('badge')->get()->pluck('badge.title')->sort()->values()->all())
        ->toBe(['Bitirici', 'İlk Ders']);
});

it('lets moderators award badges manually only once', function () {
    $badge = Badge::create(['title' => 'Yıldız', 'trigger' => BadgeTrigger::Manual]);
    $student = userWithRole();
    $this->actingAs(userWithRole('moderator'));

    $this->post(route('studio.badges.assign', $badge), ['email' => $student->email])->assertSessionHas('success');
    $this->post(route('studio.badges.assign', $badge), ['email' => $student->email])->assertSessionHas('error');
    expect($student->badgeAssignments()->count())->toBe(1);
});
