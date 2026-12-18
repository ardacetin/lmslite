<?php

use App\Models\Batch;
use App\Models\ContentPackage;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Services\EnrollmentService;
use App\Services\ProgressService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-18 10:00'));
    Storage::fake('local');

    $this->course = Course::factory()->withLessons(2, 2)->create(['enforce_lesson_completion' => false]);
    [$this->first, $this->second, $this->third, $this->fourth] = $this->course->orderedLessons()->all();
    [$this->chapterOne, $this->chapterTwo] = $this->course->chapters->all();

    $this->student = userWithRole('student');
    app(EnrollmentService::class)->enroll($this->student, $this->course);
});

/* ------------------------------------------------------------------ rules */

it('holds a lesson back until its fixed release date', function () {
    $this->second->update(['release_at' => Carbon::parse('2026-12-21 09:00')]);

    $this->actingAs($this->student)->get(route('lessons.show', [$this->course, $this->second]))
        ->assertOk()
        ->assertSee(__('This lesson is not available yet'))
        ->assertSee(trans_choice('Available in :count day|Available in :count days', 3))
        ->assertDontSee($this->second->body);

    $this->travelTo(Carbon::parse('2026-12-21 09:00'));
    $this->actingAs($this->student)->get(route('lessons.show', [$this->course, $this->second]))
        ->assertOk()->assertDontSee(__('This lesson is not available yet'));
});

it('opens a lesson a number of days after the learner enrolled', function () {
    $this->second->update(['release_after_days' => 3]);
    $service = app(ProgressService::class);

    expect($service->availableAt($this->student, $this->second->fresh())?->toDateTimeString())->toBe('2026-12-21 00:00:00');

    // Someone who enrolls later waits from their own enrollment date.
    $this->travelTo(Carbon::parse('2026-12-20 15:00'));
    $late = userWithRole('student');
    app(EnrollmentService::class)->enroll($late, $this->course);
    expect($service->availableAt($late, $this->second->fresh())?->toDateString())->toBe('2026-12-23');

    $this->travelTo(Carbon::parse('2026-12-21 00:00'));
    expect($service->availableAt($this->student, $this->second->fresh()))->toBeNull();
    $this->actingAs($this->student)->get(route('lessons.show', [$this->course, $this->second]))->assertOk()->assertSee($this->second->title);
    expect($service->availableAt($late, $this->second->fresh()))->not->toBeNull();
});

it('applies the chapter rule to its lessons, and a lesson rule wins over it', function () {
    $this->chapterTwo->update(['release_at' => Carbon::parse('2027-01-15 09:00')]);
    $service = app(ProgressService::class);

    expect($service->availableAt($this->student, $this->third->fresh()))->not->toBeNull()
        ->and($service->availableAt($this->student, $this->fourth->fresh()))->not->toBeNull()
        ->and($service->availableAt($this->student, $this->first->fresh()))->toBeNull();

    // The lesson's own rule replaces the chapter's, either way.
    $this->third->update(['release_after_days' => 1]);
    expect($service->availableAt($this->student, $this->third->fresh())?->toDateString())->toBe('2026-12-19');

    $this->first->update(['release_at' => Carbon::parse('2026-12-25 09:00')]);
    expect($service->availableAt($this->student, $this->first->fresh())?->toDateString())->toBe('2026-12-25');
});

it('never holds back the course team or moderators', function () {
    $this->second->update(['release_at' => Carbon::parse('2027-01-15 09:00')]);
    $instructor = userWithRole('instructor');
    $this->course->instructors()->attach($instructor);

    foreach ([$instructor, userWithRole('moderator'), userWithRole('admin')] as $user) {
        $this->actingAs($user)->get(route('lessons.show', [$this->course, $this->second]))
            ->assertOk()->assertDontSee(__('This lesson is not available yet'));
    }
});

it('keeps free preview lessons open to guests and learners', function () {
    $this->second->update(['release_at' => Carbon::parse('2027-01-15 09:00'), 'include_in_preview' => true]);

    $this->get(route('lessons.show', [$this->course, $this->second]))->assertOk()->assertDontSee(__('This lesson is not available yet'));
    $this->actingAs($this->student)->get(route('lessons.show', [$this->course, $this->second]))->assertOk()->assertDontSee(__('This lesson is not available yet'));
});

it('works together with the lesson order', function () {
    $this->course->update(['enforce_lesson_completion' => true]);
    $this->second->update(['release_at' => Carbon::parse('2027-01-15 09:00')]);
    $service = app(ProgressService::class);
    $service->markComplete($this->student, $this->first);

    // The unreleased lesson cannot be completed, so the one after it stays locked behind it.
    expect($service->markComplete($this->student, $this->second))->toBeNull()
        ->and($service->isLocked($this->student, $this->third->fresh()))->toBeTrue();

    $this->actingAs($this->student)->get(route('lessons.show', [$this->course, $this->third]))
        ->assertRedirect(route('lessons.show', [$this->course, $this->second]));
});

/* ------------------------------------------------------------ other paths */

it('blocks the attachment, package files, completion and package tracking of an unreleased lesson', function () {
    $this->second->update(['release_at' => Carbon::parse('2027-01-15 09:00'), 'attachment_path' => 'lessons/notes.pdf', 'attachment_name' => 'notes.pdf']);
    Storage::disk('local')->put('lessons/notes.pdf', 'pdf');
    $package = ContentPackage::create(['lesson_id' => $this->second->id, 'uuid' => (string) Str::uuid(), 'type' => ContentPackage::H5P, 'auto_complete' => true]);
    Storage::disk('local')->put($package->directory().'/h5p.json', '{}');

    $this->actingAs($this->student);
    $this->get(route('lessons.attachment', [$this->course, $this->second]))->assertForbidden();
    $this->get(route('lessons.package.file', [$this->course, $this->second, 'path' => 'h5p.json']))->assertForbidden();
    $this->postJson(route('lessons.package.track', [$this->course, $this->second]), ['completed' => true])->assertForbidden();
    $this->post(route('lessons.complete', [$this->course, $this->second]))->assertForbidden();
    expect($this->second->isCompletedBy($this->student))->toBeFalse();

    $this->travelTo(Carbon::parse('2027-01-15 09:00'));
    $this->get(route('lessons.attachment', [$this->course, $this->second]))->assertOk();
    $this->get(route('lessons.package.file', [$this->course, $this->second, 'path' => 'h5p.json']))->assertOk();
});

it('opens a quiz in an unreleased lesson only when the lesson opens', function () {
    $quiz = Quiz::factory()->create(['course_id' => $this->course->id]);
    $this->second->update(['quiz_id' => $quiz->id, 'release_after_days' => 2]);

    $this->actingAs($this->student)->get(route('quizzes.show', $quiz))->assertForbidden();

    $this->travelTo(Carbon::parse('2026-12-20 00:00'));
    $this->actingAs($this->student)->get(route('quizzes.show', $quiz))->assertOk();
});

/* -------------------------------------------------------------- learner UI */

it('shows when lessons open in the course outline and on the course page', function () {
    $this->second->update(['release_at' => Carbon::parse('2026-12-21 09:00')]);
    $this->chapterTwo->update(['release_at' => Carbon::parse('2027-01-15 09:00')]);
    $far = Carbon::parse('2027-01-15 09:00');
    $farLabel = __('Available on :date', ['date' => $far->translatedFormat('d M Y')]);

    $this->actingAs($this->student)->get(route('lessons.show', [$this->course, $this->first]))
        ->assertOk()
        ->assertSee(trans_choice('Available in :count day|Available in :count days', 3))
        ->assertSee($farLabel)
        ->assertSee(__('Next lesson'))
        ->assertDontSee(route('lessons.show', [$this->course, $this->second]).'"', false);

    $this->actingAs($this->student)->get(route('courses.show', $this->course))
        ->assertOk()
        ->assertSee(trans_choice('Available in :count day|Available in :count days', 3))
        ->assertSee($farLabel)
        ->assertDontSee(route('lessons.show', [$this->course, $this->third]), false);
});

it('describes relative rules to visitors who have not enrolled', function () {
    $this->second->update(['release_after_days' => 5]);

    $this->get(route('courses.show', $this->course))
        ->assertOk()->assertSee(trans_choice(':count day after enrolling|:count days after enrolling', 5));
});

it('does not jump to a next lesson that is not released yet', function () {
    $this->second->update(['release_at' => Carbon::parse('2027-01-15 09:00')]);

    $this->actingAs($this->student)->from(route('lessons.show', [$this->course, $this->first]))
        ->post(route('lessons.complete', [$this->course, $this->first]), ['next' => 1])
        ->assertRedirect(route('lessons.show', [$this->course, $this->first]));
    expect($this->first->isCompletedBy($this->student))->toBeTrue();
});

/* ------------------------------------------------------------------ studio */

it('saves release rules from the lesson form and the curriculum', function () {
    $admin = userWithRole('admin');

    $this->actingAs($admin)->put(route('studio.lessons.update', $this->second), [
        'title' => $this->second->title, 'release_mode' => 'date', 'release_at' => '2026-12-24T09:30',
    ])->assertSessionHasNoErrors();
    expect($this->second->fresh()->release_at->toDateTimeString())->toBe('2026-12-24 09:30:00')
        ->and($this->second->fresh()->release_after_days)->toBeNull();

    $this->actingAs($admin)->put(route('studio.lessons.update', $this->second), [
        'title' => $this->second->title, 'release_mode' => 'days', 'release_after_days' => 7, 'release_at' => '2026-12-24T09:30',
    ])->assertSessionHasNoErrors();
    expect($this->second->fresh()->release_at)->toBeNull()->and($this->second->fresh()->release_after_days)->toBe(7);

    $this->actingAs($admin)->put(route('studio.chapters.update', $this->chapterTwo), [
        'title' => 'Part two', 'release_mode' => 'days', 'release_after_days' => 14,
    ])->assertSessionHasNoErrors();
    expect($this->chapterTwo->fresh()->release_after_days)->toBe(14);

    // Renaming keeps the rule; "always available" clears it.
    $this->actingAs($admin)->put(route('studio.chapters.update', $this->chapterTwo), ['title' => 'Renamed']);
    expect($this->chapterTwo->fresh()->release_after_days)->toBe(14);
    $this->actingAs($admin)->put(route('studio.chapters.update', $this->chapterTwo), ['title' => 'Renamed', 'release_mode' => 'none']);
    expect($this->chapterTwo->fresh()->releaseMode())->toBe('none');

    $this->actingAs($admin)->get(route('studio.courses.curriculum', $this->course))->assertOk()->assertSee(__('Release schedule'));
    $this->actingAs($admin)->get(route('studio.lessons.edit', $this->second))->assertOk()->assertSee(__('Days after enrolling'));
});

it('validates release rules and keeps other instructors out', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin)->put(route('studio.lessons.update', $this->second), ['title' => 'X', 'release_mode' => 'days'])
        ->assertSessionHasErrors('release_after_days');
    $this->actingAs($admin)->put(route('studio.lessons.update', $this->second), ['title' => 'X', 'release_mode' => 'date', 'release_at' => 'soon'])
        ->assertSessionHasErrors('release_at');

    $this->actingAs(userWithRole('instructor'))->put(route('studio.chapters.update', $this->chapterOne), [
        'title' => 'Hijack', 'release_mode' => 'days', 'release_after_days' => 3,
    ])->assertForbidden();
});

/* ----------------------------------------------------------- prerequisites */

it('requires prerequisite courses to be completed before self enrollment', function () {
    $advanced = Course::factory()->withLessons(1, 1)->create();
    $advanced->prerequisites()->attach($this->course);
    Enrollment::where('user_id', $this->student->id)->update(['progress' => 40]);

    $this->actingAs($this->student)->get(route('courses.show', $advanced))
        ->assertOk()
        ->assertSee(__('Complete these courses first'))
        ->assertSee(route('courses.show', $this->course), false)
        ->assertSee('%40')
        ->assertDontSee(__('Enroll now'));

    $this->actingAs($this->student)->post(route('courses.enroll', $advanced))
        ->assertRedirect(route('courses.show', $advanced))->assertSessionHas('error', __('Complete the prerequisite courses first.'));
    expect($this->student->isEnrolledIn($advanced))->toBeFalse();

    Enrollment::where('user_id', $this->student->id)->update(['progress' => 100, 'completed_at' => now()]);
    $this->actingAs($this->student)->get(route('courses.show', $advanced))->assertDontSee(__('Complete these courses first'))->assertSee(__('Enroll now'));
    $this->actingAs($this->student)->post(route('courses.enroll', $advanced));
    expect($this->student->isEnrolledIn($advanced))->toBeTrue();
});

it('lets staff and batches enroll learners who miss prerequisites', function () {
    $advanced = Course::factory()->withLessons(1, 1)->create();
    $advanced->prerequisites()->attach($this->course);
    $learner = userWithRole('student');

    $this->actingAs(userWithRole('admin'))->post(route('studio.courses.students.store', $advanced), ['email' => $learner->email])->assertSessionHasNoErrors();
    expect($learner->isEnrolledIn($advanced))->toBeTrue();

    $other = userWithRole('student');
    $batch = Batch::factory()->create();
    $batch->courses()->attach($advanced);
    app(EnrollmentService::class)->enrollInBatch($other, $batch, force: true);
    expect($other->isEnrolledIn($advanced))->toBeTrue();
});

it('ignores unpublished prerequisites', function () {
    $advanced = Course::factory()->create();
    $advanced->prerequisites()->attach(Course::factory()->draft()->create());

    expect(app(EnrollmentService::class)->canSelfEnroll(userWithRole('student'), $advanced))->toBeTrue();
});

it('edits prerequisites in the course settings and refuses a course requiring itself', function () {
    $admin = userWithRole('admin');
    $advanced = Course::factory()->create();

    $this->actingAs($admin)->put(route('studio.courses.settings.update', $advanced), ['prerequisites' => [$this->course->id]])
        ->assertSessionHasNoErrors();
    expect($advanced->prerequisites()->pluck('courses.id')->all())->toBe([$this->course->id]);

    $this->actingAs($admin)->put(route('studio.courses.settings.update', $advanced), ['prerequisites' => [$advanced->id]])
        ->assertSessionHasErrors('prerequisites.0');
    expect($advanced->prerequisites()->count())->toBe(1);

    $this->actingAs($admin)->get(route('studio.courses.settings', $advanced))->assertOk()->assertSee(__('Prerequisites'));

    $this->actingAs($admin)->put(route('studio.courses.settings.update', $advanced), []);
    expect($advanced->prerequisites()->count())->toBe(0);
});

it('continues from a released lesson rather than one that is not open yet', function () {
    $this->first->update(['release_after_days' => 2]);
    Enrollment::where('user_id', $this->student->id)->update(['current_lesson_id' => $this->first->id]);

    $this->actingAs($this->student)->get(route('courses.learn', $this->course))
        ->assertRedirect(route('lessons.show', [$this->course, $this->second]));
});
