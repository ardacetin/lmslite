<?php

use App\Enums\AssignmentType;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Quiz;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');

    $this->instructor = userWithRole('instructor');
    $this->course = Course::factory()->withLessons(1, 2)->create();
    $this->course->instructors()->attach($this->instructor);
    [$this->preview, $this->locked] = $this->course->orderedLessons()->all();

    $this->preview->update(['include_in_preview' => true, 'body' => 'ÖNİZLEME-İÇERİĞİ']);
    $this->quiz = Quiz::factory()->create(['course_id' => $this->course->id]);
    $this->assignment = Assignment::create(['title' => 'Gizli Ödev', 'question' => 'GİZLİ-ÖDEV-SORUSU', 'type' => AssignmentType::Text, 'course_id' => $this->course->id]);
    $this->locked->update([
        'body' => 'GİZLİ-DERS-İÇERİĞİ',
        'video_url' => 'https://www.youtube.com/watch?v=SECRETVIDEO',
        'quiz_id' => $this->quiz->id,
        'assignment_id' => $this->assignment->id,
    ]);

    // Upload the attachment through the studio, as an instructor would.
    $this->actingAs($this->instructor)->put(route('studio.lessons.update', $this->locked), [
        'title' => $this->locked->title,
        'body' => 'GİZLİ-DERS-İÇERİĞİ',
        'quiz_id' => $this->quiz->id,
        'assignment_id' => $this->assignment->id,
        'attachment' => UploadedFile::fake()->create('notlar.pdf', 20, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $this->locked->refresh();
    auth()->logout();
});

it('stores lesson attachments on the private disk', function () {
    Storage::disk('local')->assertExists($this->locked->attachment_path);
    Storage::disk('public')->assertMissing($this->locked->attachment_path);
    expect($this->locked->attachment_url)->toContain('/attachment')->not->toContain('/storage/');
});

it('keeps non-preview lessons away from guests', function () {
    $this->get(route('lessons.show', [$this->course, $this->locked]))->assertRedirect(route('login'));
    $this->get(route('lessons.attachment', [$this->course, $this->locked]))->assertNotFound();
    $this->get(route('courses.show', $this->course))->assertOk()
        ->assertDontSee('GİZLİ-DERS-İÇERİĞİ')->assertDontSee('SECRETVIDEO')->assertDontSee('GİZLİ-ÖDEV-SORUSU');
});

it('keeps non-preview lessons, files, quizzes and assignments away from users who are not enrolled', function () {
    $this->actingAs(userWithRole());

    $this->get(route('lessons.show', [$this->course, $this->locked]))->assertRedirect(route('courses.show', $this->course));
    $this->get(route('lessons.attachment', [$this->course, $this->locked]))->assertForbidden();
    $this->get(route('quizzes.show', $this->quiz))->assertForbidden();
    $this->get(route('quizzes.attempt', $this->quiz))->assertForbidden();
    $this->get(route('assignments.show', $this->assignment))->assertForbidden();
    $this->post(route('lessons.complete', [$this->course, $this->locked]))->assertForbidden();
});

it('shows preview lessons without leaking the locked ones', function () {
    $this->get(route('lessons.show', [$this->course, $this->preview]))->assertOk()
        ->assertSee('ÖNİZLEME-İÇERİĞİ')->assertDontSee('GİZLİ-DERS-İÇERİĞİ')->assertDontSee('SECRETVIDEO');

    app(Settings::class)->set(['allow_guest_access' => false]);
    $this->get(route('lessons.show', [$this->course, $this->preview]))->assertRedirect(route('login'));
});

it('gives enrolled learners and instructors full access', function () {
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);

    $this->actingAs($student)->get(route('lessons.show', [$this->course, $this->locked]))->assertOk()->assertSee('GİZLİ-DERS-İÇERİĞİ');
    $this->actingAs($student)->get(route('lessons.attachment', [$this->course, $this->locked]))->assertOk()->assertDownload('notlar.pdf');
    $this->actingAs($this->instructor)->get(route('lessons.attachment', [$this->course, $this->locked]))->assertOk();
});

it('does not serve lessons of unpublished courses to enrolled learners', function () {
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);
    $this->course->update(['published' => false]);

    $this->actingAs($student)->get(route('lessons.show', [$this->course, $this->locked]))->assertRedirect();
    $this->actingAs($student)->get(route('lessons.attachment', [$this->course, $this->locked]))->assertForbidden();
});
