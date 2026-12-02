<?php

use App\Enums\AssignmentType;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->instructor = userWithRole('instructor');
    $this->course = Course::factory()->withLessons()->create();
    $this->course->instructors()->attach($this->instructor);
    $this->student = userWithRole();
    $this->student->enrollments()->create(['course_id' => $this->course->id]);
});

it('accepts a pdf submission and lets the instructor grade it', function () {
    $assignment = Assignment::create(['title' => 'Ödev', 'question' => 'Yap', 'type' => AssignmentType::Pdf, 'course_id' => $this->course->id, 'created_by' => $this->instructor->id]);

    $this->actingAs($this->student)->post(route('assignments.submit', $assignment), [
        'file' => UploadedFile::fake()->create('rapor.pdf', 100, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $submission = $assignment->submissions()->first();
    expect($submission->attachment_name)->toBe('rapor.pdf');
    Storage::disk('local')->assertExists($submission->attachment_path);

    // Only the owner and graders can download the file.
    $this->actingAs(userWithRole())->get(route('assignments.file', $submission))->assertForbidden();
    $this->actingAs($this->instructor)->get(route('assignments.file', $submission))->assertOk();

    $this->put(route('studio.assignment-submissions.update', $submission), ['status' => 'pass', 'comments' => 'Harika'])->assertRedirect();
    expect($submission->fresh()->status->value)->toBe('pass');

    // Graded submissions cannot be changed by the learner anymore.
    $this->actingAs($this->student)->post(route('assignments.submit', $assignment), ['file' => UploadedFile::fake()->create('yeni.pdf', 10, 'application/pdf')])
        ->assertSessionHas('error');
});

it('rejects wrong file types', function () {
    $assignment = Assignment::create(['title' => 'Ödev', 'question' => 'Yap', 'type' => AssignmentType::Pdf, 'course_id' => $this->course->id]);

    $this->actingAs($this->student)->post(route('assignments.submit', $assignment), [
        'file' => UploadedFile::fake()->create('virus.exe', 10),
    ])->assertSessionHasErrors('file');
});

it('stores url submissions', function () {
    $assignment = Assignment::create(['title' => 'Proje', 'question' => 'Link', 'type' => AssignmentType::Url, 'course_id' => $this->course->id]);

    $this->actingAs($this->student)->post(route('assignments.submit', $assignment), ['url' => 'https://github.com/example/repo'])
        ->assertSessionHasNoErrors();

    expect($assignment->submissions()->first()->url)->toBe('https://github.com/example/repo');
});
