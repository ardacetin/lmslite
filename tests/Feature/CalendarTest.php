<?php

use App\Enums\AssignmentType;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Batch;
use App\Models\BatchTimetable;
use App\Models\CertificateRequest;
use App\Models\Course;
use App\Models\LiveClass;
use App\Services\CalendarService;
use App\Support\Ics;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-01-05 09:00', 'Europe/Istanbul'));

    $this->student = userWithRole();
    $this->instructor = userWithRole('instructor');
    $this->evaluator = userWithRole('evaluator');

    $this->batch = Batch::factory()->create(['title' => 'Ocak grubu', 'start_date' => '2027-01-04', 'end_date' => '2027-02-20']);
    $this->batch->enrollments()->create(['user_id' => $this->student->id]);
    $this->batch->instructors()->attach($this->instructor);
    $this->liveClass = LiveClass::create(['batch_id' => $this->batch->id, 'title' => 'Canlı oturum', 'starts_at' => '2027-01-10 10:00:00', 'duration' => 90, 'join_url' => 'https://meet.example.com/abc']);
    $this->entry = BatchTimetable::create(['batch_id' => $this->batch->id, 'title' => 'Proje teslimi', 'date' => '2027-01-12', 'start_time' => '14:00', 'end_time' => '15:00']);

    $this->otherBatch = Batch::factory()->create(['title' => 'Başka grup', 'start_date' => '2027-01-06', 'end_date' => '2027-01-30']);
    LiveClass::create(['batch_id' => $this->otherBatch->id, 'title' => 'Yabancı oturum', 'starts_at' => '2027-01-11 10:00:00']);

    $this->course = Course::factory()->create();
    $this->course->instructors()->attach($this->instructor);
    $this->student->enrollments()->create(['course_id' => $this->course->id]);
    $this->assignment = Assignment::create(['title' => 'Rapor', 'question' => 'Yazın', 'type' => AssignmentType::Text, 'course_id' => $this->course->id, 'due_at' => '2027-01-15 23:59:00']);
    $this->hiddenAssignment = Assignment::create(['title' => 'Gizli ödev', 'question' => 'X', 'type' => AssignmentType::Text, 'course_id' => Course::factory()->create()->id, 'due_at' => '2027-01-16 12:00:00']);

    $this->appointment = CertificateRequest::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'evaluator_id' => $this->evaluator->id, 'date' => '2027-01-20', 'start_time' => '11:00', 'end_time' => '11:30']);
    CertificateRequest::create(['user_id' => userWithRole()->id, 'course_id' => $this->course->id, 'evaluator_id' => userWithRole('evaluator')->id, 'date' => '2027-01-21', 'start_time' => '11:00', 'end_time' => '11:30']);
    CertificateRequest::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'evaluator_id' => $this->evaluator->id, 'date' => '2027-01-22', 'start_time' => '11:00', 'end_time' => '11:30', 'status' => 'cancelled']);
});

function uidsFor($user): array
{
    return app(CalendarService::class)
        ->eventsFor($user, CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-02-28 23:59'))
        ->pluck('uid')->all();
}

it('shows learners only the items of their own batches, courses and appointments', function () {
    $uids = uidsFor($this->student);

    expect($uids)->toContain(
        "live-class-{$this->liveClass->id}",
        "timetable-{$this->entry->id}",
        "batch-{$this->batch->id}-start",
        "batch-{$this->batch->id}-end",
        "assignment-{$this->assignment->id}-due",
        "evaluation-{$this->appointment->id}",
    )->and($uids)->toHaveCount(6);
});

it('shows nothing to a user without enrolments', function () {
    expect(uidsFor(userWithRole()))->toBe([]);
});

it('shows instructors the batches and courses they teach', function () {
    $uids = uidsFor($this->instructor);

    expect($uids)->toContain("live-class-{$this->liveClass->id}", "timetable-{$this->entry->id}", "assignment-{$this->assignment->id}-due")
        ->not->toContain("assignment-{$this->hiddenAssignment->id}-due", "evaluation-{$this->appointment->id}");
});

it('shows evaluators the appointments they run, with the learner name', function () {
    $events = app(CalendarService::class)->eventsFor($this->evaluator, CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2027-02-28'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->title)->toContain($this->student->name)
        ->and($events->first()->url)->toBe(route('studio.evaluations.show', $this->appointment))
        ->and($events->first()->start->format('Y-m-d H:i'))->toBe('2027-01-20 11:00');
});

it('includes assignments of a batch the learner belongs to', function () {
    $batchAssignment = Assignment::create(['title' => 'Grup ödevi', 'question' => 'X', 'type' => AssignmentType::Text, 'due_at' => '2027-01-18 12:00:00']);
    $this->batch->assessments()->create(['assessable_type' => 'assignment', 'assessable_id' => $batchAssignment->id]);

    expect(uidsFor($this->student))->toContain("assignment-{$batchAssignment->id}-due")
        ->and(uidsFor(userWithRole()))->not->toContain("assignment-{$batchAssignment->id}-due");
});

it('limits events to the requested range', function () {
    $events = app(CalendarService::class)->eventsFor($this->student, CarbonImmutable::parse('2027-01-10'), CarbonImmutable::parse('2027-01-12 23:59'));

    expect($events->pluck('uid')->all())->toBe(["live-class-{$this->liveClass->id}", "timetable-{$this->entry->id}"])
        ->and($events->first()->end->format('H:i'))->toBe('11:30');
});

it('renders the calendar page for signed-in users only', function () {
    $this->get(route('calendar.index'))->assertRedirect(route('login'));

    $this->actingAs($this->student)->get(route('calendar.index', ['month' => '2027-01']))
        ->assertOk()
        ->assertSee('Canlı oturum')->assertSee('Proje teslimi')
        ->assertSee(__('Due: :title', ['title' => 'Rapor']))
        ->assertDontSee('Yabancı oturum')->assertDontSee('Gizli ödev')
        ->assertSee(route('calendar.feed', $this->student->fresh()->calendar_token))
        ->assertSee(__('Reset link'));

    $this->actingAs($this->student)->get(route('calendar.index', ['month' => 'nope']))->assertSessionHasErrors('month');
});

it('serves a valid ICS feed for the secret token', function () {
    $this->liveClass->update(['title' => 'Oturum, bölüm 1; giriş', 'description' => "Satır bir\nYol C:\\ders"]);
    $this->entry->update(['title' => str_repeat('Çok uzun başlık ', 10)]);
    $token = $this->student->calendarToken();

    $response = $this->get("/calendar/{$token}.ics")->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('text/calendar');

    $body = $response->getContent();
    expect($body)->toStartWith("BEGIN:VCALENDAR\r\n")
        ->toEndWith("END:VCALENDAR\r\n")
        ->toContain("VERSION:2.0\r\n", 'PRODID:', "CALSCALE:GREGORIAN\r\n", "METHOD:PUBLISH\r\n", 'X-WR-CALNAME:')
        ->toContain("UID:live-class-{$this->liveClass->id}@")
        // 10:00 in Istanbul is 07:00 UTC.
        ->toContain("DTSTART:20270110T070000Z\r\n", "DTEND:20270110T083000Z\r\n")
        ->toContain("DTSTART;VALUE=DATE:20270104\r\nDTEND;VALUE=DATE:20270105\r\n")
        ->toContain('SUMMARY:Oturum\, bölüm 1\; giriş')
        ->toContain('Satır bir\nYol C:\\\\ders')
        ->toMatch('/DTSTAMP:\d{8}T\d{6}Z\r\n/')
        ->not->toContain('Yabancı oturum', 'Gizli ödev');

    expect(preg_match("/(?<!\r)\n/", $body))->toBe(0);
    foreach (explode("\r\n", rtrim($body, "\r\n")) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75)
            ->and(mb_check_encoding($line, 'UTF-8'))->toBeTrue();
    }

    // Unfolding gives back the full title.
    $unfolded = str_replace("\r\n ", '', $body);
    expect($unfolded)->toContain('SUMMARY:'.Ics::escape(str_repeat('Çok uzun başlık ', 10)));
});

it('folds long lines without splitting characters', function () {
    $folded = Ics::fold('SUMMARY:'.str_repeat('ğ', 80));

    foreach (explode("\r\n", $folded) as $i => $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75)
            ->and(mb_check_encoding($line, 'UTF-8'))->toBeTrue();
        if ($i > 0) {
            expect($line)->toStartWith(' ');
        }
    }
    expect(str_replace("\r\n ", '', $folded))->toBe('SUMMARY:'.str_repeat('ğ', 80));
});

it('returns 404 for unknown or malformed tokens and for deactivated users', function () {
    $this->get('/calendar/'.str_repeat('a', 48).'.ics')->assertNotFound();
    $this->get('/calendar/short.ics')->assertNotFound();

    $token = $this->student->calendarToken();
    $this->student->update(['is_active' => false]);
    $this->get("/calendar/{$token}.ics")->assertNotFound();
});

it('invalidates the old feed link when the token is reset', function () {
    $old = $this->student->calendarToken();
    $this->get("/calendar/{$old}.ics")->assertOk();

    $this->actingAs($this->student)->post(route('calendar.reset'))->assertRedirect()->assertSessionHas('success');
    $new = $this->student->fresh()->calendar_token;

    expect($new)->not->toBe($old)->toHaveLength(48);
    $this->get("/calendar/{$old}.ics")->assertNotFound();
    $this->get("/calendar/{$new}.ics")->assertOk();
});

it('lets batch members download a single live class', function () {
    $this->actingAs($this->student)->get(route('calendar.live-class', $this->liveClass))
        ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="live-class-'.$this->liveClass->id.'.ics"')
        ->assertSee('SUMMARY:Canlı oturum', false);

    $this->actingAs(userWithRole())->get(route('calendar.live-class', $this->liveClass))->assertForbidden();
});

it('saves an optional due date on assignments from the studio', function () {
    $this->actingAs($this->instructor)->put(route('studio.assignments.update', $this->assignment), [
        'title' => 'Rapor', 'question' => 'Yazın', 'type' => 'text', 'course_id' => $this->course->id, 'due_at' => '2027-02-01T17:00',
    ])->assertSessionHasNoErrors();
    expect($this->assignment->fresh()->due_at->format('Y-m-d H:i'))->toBe('2027-02-01 17:00');

    $this->actingAs($this->instructor)->get(route('studio.assignments.index'))->assertOk()->assertSee('01 Şub 2027 17:00');

    $this->actingAs($this->instructor)->put(route('studio.assignments.update', $this->assignment), [
        'title' => 'Rapor', 'question' => 'Yazın', 'type' => 'text', 'due_at' => 'yarın',
    ])->assertSessionHasErrors('due_at');
});

it('accepts work after the due date but marks it late', function () {
    $this->actingAs($this->student)->get(route('assignments.show', $this->assignment))
        ->assertOk()->assertSee(__('Due: :date', ['date' => $this->assignment->due_at->translatedFormat('d M Y H:i')]));

    $this->travelTo(CarbonImmutable::parse('2027-01-16 10:00', 'Europe/Istanbul'));
    $this->actingAs($this->student)->get(route('assignments.show', $this->assignment))
        ->assertSee(__('The due date has passed. You can still submit, but your work will be marked late.'));

    $this->actingAs($this->student)->post(route('assignments.submit', $this->assignment), ['answer' => 'Geç kalan cevap'])
        ->assertSessionHas('success');

    $submission = AssignmentSubmission::firstWhere('user_id', $this->student->id);
    expect($submission->isLate())->toBeTrue();

    $this->actingAs($this->student)->get(route('assignments.show', $this->assignment))->assertSee(__('Late'));
    $this->actingAs($this->instructor)->get(route('studio.assignment-submissions.index', ['assignment' => $this->assignment->id, 'status' => 'all']))
        ->assertOk()->assertSee(__('Late'));
    $this->actingAs($this->instructor)->get(route('studio.assignment-submissions.show', $submission))->assertOk()->assertSee(__('Late'));
});

it('does not mark work handed in on time as late', function () {
    $this->actingAs($this->student)->post(route('assignments.submit', $this->assignment), ['answer' => 'Zamanında'])->assertSessionHas('success');

    $submission = AssignmentSubmission::firstWhere('user_id', $this->student->id);
    expect($submission->isLate())->toBeFalse();
    $this->actingAs($this->instructor)->get(route('studio.assignment-submissions.index', ['status' => 'all']))->assertDontSee(__('Late'));
});
