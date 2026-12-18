<?php

use App\Enums\AssignmentStatus;
use App\Enums\EmailTemplateKey;
use App\Mail\TemplateMail;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Models\Enrollment;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Services\CourseReport;
use App\Services\LifecycleMailer;
use App\Support\EmailDefaults;
use App\Support\Settings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;

/** Rows of the first sheet of a downloaded .xlsx. */
function firstSheetRows(TestResponse $response): array
{
    $reader = new Reader;
    $reader->open($response->baseResponse->getFile()->getPathname());
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
        break;
    }
    $reader->close();

    return $rows;
}

/** Enrol a new learner, enrolled $daysAgo days ago. */
function enrolLearner(Course $course, string $name, int $daysAgo = 40, array $attrs = []): Enrollment
{
    $user = User::factory()->create(['name' => $name]);
    $user->assignRole('student');
    $enrollment = $user->enrollments()->create(['course_id' => $course->id]);
    $enrollment->forceFill(['created_at' => now()->subDays($daysAgo)] + $attrs)->save();

    return $enrollment;
}

function completeLessons(Enrollment $enrollment, array $lessons, ?CarbonInterface $at = null): void
{
    foreach ($lessons as $lesson) {
        LessonProgress::query()->create(['user_id' => $enrollment->user_id, 'lesson_id' => $lesson->id, 'course_id' => $enrollment->course_id, 'completed_at' => $at ?? now()]);
    }
}

beforeEach(function () {
    Mail::fake();
    $this->withoutDefer();
    app(Settings::class)->set(['mail_enabled' => true]);

    $this->instructor = userWithRole('instructor');
    $this->course = Course::factory()->withLessons(1, 4)->create(['title' => 'Rapor Eğitimi']);
    $this->course->instructors()->attach($this->instructor);
    $this->lessons = $this->course->orderedLessons();
});

/** A: idle since enrolment 20 days ago; B: last lesson 10 days ago; C, D, G: recently active; E: completed; F: new. */
function inactivityDataset(Course $course, $lessons): array
{
    $a = enrolLearner($course, 'Ayla Pasif', 20);
    $b = enrolLearner($course, 'Burak Eski', 40);
    completeLessons($b, [$lessons[0]], now()->subDays(10));
    $c = enrolLearner($course, 'Cem Açtı', 40, ['last_activity_at' => now()->subDays(2)]);
    $d = enrolLearner($course, 'Deniz Sınav', 40);
    $quiz = Quiz::factory()->create(['course_id' => $course->id]);
    QuizSubmission::query()->create(['quiz_id' => $quiz->id, 'user_id' => $d->user_id, 'course_id' => $course->id])->forceFill(['created_at' => now()->subDays(3)])->save();
    $e = enrolLearner($course, 'Ece Bitirdi', 40, ['completed_at' => now()->subDays(30), 'progress' => 100]);
    $f = enrolLearner($course, 'Fatih Yeni', 3);
    $g = enrolLearner($course, 'Gül Ödev', 40);
    $assignment = Assignment::query()->create(['title' => 'Ödev', 'question' => 'Soru', 'type' => 'text', 'course_id' => $course->id]);
    $assignment->submissions()->create(['user_id' => $g->user_id, 'answer' => 'Cevap'])->forceFill(['created_at' => now()->subDay()])->save();

    return compact('a', 'b', 'c', 'd', 'e', 'f', 'g');
}

it('lists enrolled, unfinished learners with no activity for the chosen period', function () {
    inactivityDataset($this->course, $this->lessons);
    $report = new CourseReport($this->course);

    expect($report->inactive(14)->pluck('enrollment.user.name')->all())->toBe(['Ayla Pasif'])
        ->and($report->inactive(7)->pluck('enrollment.user.name')->all())->toBe(['Ayla Pasif', 'Burak Eski'])
        ->and($report->inactive(30)->all())->toBe([]);

    $this->actingAs($this->instructor)->get(route('studio.courses.reports', [$this->course, 'days' => 7]))
        ->assertOk()->assertSee('Ayla Pasif')->assertSee('Burak Eski')
        ->assertDontSee('Cem Açtı')->assertDontSee('Deniz Sınav')->assertDontSee('Ece Bitirdi')->assertDontSee('Fatih Yeni')->assertDontSee('Gül Ödev');

    // An unknown period falls back to 14 days.
    $this->actingAs($this->instructor)->get(route('studio.courses.reports', [$this->course, 'days' => 999]))
        ->assertOk()->assertSee('Ayla Pasif')->assertDontSee('Burak Eski');
});

it('exports the inactive learners to Excel', function () {
    inactivityDataset($this->course, $this->lessons);

    $response = $this->actingAs($this->instructor)->get(route('studio.courses.reports.inactive', [$this->course, 'days' => 7]))->assertOk();
    $rows = firstSheetRows($response);

    expect($rows[0])->toBe([__('Full name'), __('Email'), __('Progress').' (%)', __('Last activity'), __('Enrolled'), __('Current lesson')])
        ->and(array_column(array_slice($rows, 1), 0))->toBe(['Ayla Pasif', 'Burak Eski']);
});

it('records lesson visits as activity at most once an hour', function () {
    $enrollment = enrolLearner($this->course, 'Ziyaretçi');
    $this->actingAs($enrollment->user);
    $show = fn () => $this->get(route('lessons.show', [$this->course, $this->lessons[0]]))->assertOk();

    $show();
    $first = $enrollment->fresh()->last_activity_at;
    expect($first)->not->toBeNull();

    $this->travel(30)->minutes();
    $show();
    expect($enrollment->fresh()->last_activity_at->equalTo($first))->toBeTrue();

    $this->travel(2)->hours();
    $show();
    expect($enrollment->fresh()->last_activity_at->gt($first))->toBeTrue();
});

it('reminds selected learners once every three days, by notification and email', function () {
    ['a' => $a, 'b' => $b, 'e' => $e] = inactivityDataset($this->course, $this->lessons);
    $other = Course::factory()->withLessons(1, 1)->create();
    $foreign = enrolLearner($other, 'Başka Kurs');
    $this->actingAs($this->instructor);

    $this->post(route('studio.courses.reports.remind', $this->course), ['enrollments' => [$a->id, $b->id, $e->id, $foreign->id]])
        ->assertSessionHas('success', trans_choice(':count reminder sent.|:count reminders sent.', 2));

    expect($a->user->notifications()->count())->toBe(1)
        ->and($b->user->notifications()->count())->toBe(1)
        ->and($e->user->notifications()->count())->toBe(0) // completed
        ->and($foreign->user->notifications()->count())->toBe(0); // another course
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($a->user->email) && str_contains($m->subjectLine, 'Rapor Eğitimi'));
    Mail::assertNotSent(TemplateMail::class, fn ($m) => $m->hasTo($foreign->user->email));

    // Again within three days: nothing is sent.
    $this->travel(2)->days();
    $this->post(route('studio.courses.reports.remind', $this->course), ['enrollments' => [$a->id]])->assertSessionHas('error');
    expect($a->user->notifications()->count())->toBe(1);

    $this->travel(1)->days();
    $this->post(route('studio.courses.reports.remind', $this->course), ['enrollments' => [$a->id]])->assertSessionHas('success');
    expect($a->user->notifications()->count())->toBe(2);

    $this->post(route('studio.courses.reports.remind', $this->course), ['enrollments' => []])->assertSessionHasErrors('enrollments');
});

it('respects the learner opt-out for the reminder email but still notifies in the app', function () {
    $a = enrolLearner($this->course, 'Ayla Pasif', 20);
    $a->user->update(['email_opt_out' => true]);

    $this->actingAs($this->instructor)->post(route('studio.courses.reports.remind', $this->course), ['enrollments' => [$a->id]]);

    expect($a->user->notifications()->count())->toBe(1);
    Mail::assertNothingSent();
});

it('computes drop-off per lesson and flags the three biggest', function () {
    [$l1, $l2, $l3, $l4] = $this->lessons->all();
    enrolLearner($this->course, 'n1');
    enrolLearner($this->course, 'n2');
    enrolLearner($this->course, 'opened', 40, ['current_lesson_id' => $l1->id]);
    foreach (['c1', 'c2'] as $n) {
        completeLessons(enrolLearner($this->course, $n), [$l1]);
    }
    foreach (['d1', 'd2', 'd3'] as $n) {
        completeLessons(enrolLearner($this->course, $n), [$l1, $l2]);
    }
    foreach (['f1', 'f2'] as $n) {
        completeLessons(enrolLearner($this->course, $n, 40, ['completed_at' => now(), 'progress' => 100]), [$l1, $l2, $l3, $l4]);
    }
    // Progress of someone no longer enrolled is ignored.
    LessonProgress::query()->create(['user_id' => User::factory()->create()->id, 'lesson_id' => $l4->id, 'course_id' => $this->course->id, 'completed_at' => now()]);

    $drop = (new CourseReport($this->course))->dropOff();
    $rows = $drop['lessons']->map(fn ($r) => [$r['reached'], $r['completed'], $r['drop_off'], $r['top']])->all();

    expect($drop['enrolled'])->toBe(10)
        ->and($rows)->toBe([
            [8, 7, 20.0, true],
            [7, 5, 12.5, false],
            [5, 2, 28.6, true],
            [2, 2, 60.0, true],
        ]);

    $this->actingAs($this->instructor)->get(route('studio.courses.reports', $this->course))
        ->assertOk()->assertSee(__('Drop-off by lesson'))->assertSee('%60')->assertSee('%28.6');
});

it('shows the average time from enrolment to completion', function () {
    enrolLearner($this->course, 'x', 10, ['completed_at' => now()->subDays(4)]);
    enrolLearner($this->course, 'y', 6, ['completed_at' => now()->subDays(2)]);
    enrolLearner($this->course, 'z', 6);

    expect((new CourseReport($this->course))->completionTime())->toBe(['average_days' => 5.0, 'learners' => 2]);
});

it('limits reports to the course team', function () {
    $a = enrolLearner($this->course, 'Ayla Pasif', 20);
    $routes = [
        ['get', route('studio.courses.reports', $this->course)],
        ['get', route('studio.courses.reports.inactive', $this->course)],
        ['post', route('studio.courses.reports.remind', $this->course)],
    ];

    foreach ([userWithRole('instructor'), userWithRole('evaluator'), userWithRole()] as $outsider) {
        foreach ($routes as [$method, $url]) {
            $this->actingAs($outsider)->{$method}($url, $method === 'post' ? ['enrollments' => [$a->id]] : [])->assertForbidden();
        }
    }
    expect($a->user->notifications()->count())->toBe(0);

    foreach ([$this->instructor, userWithRole('moderator')] as $member) {
        $this->actingAs($member)->get(route('studio.courses.reports', $this->course))->assertOk();
        $this->actingAs($member)->get(route('studio.courses.reports.inactive', $this->course))->assertOk();
    }
    $this->actingAs($this->instructor)->get(route('studio.courses.students', $this->course))->assertSee(route('studio.courses.reports', $this->course));
});

/** Instructor data for the weekly summary: one new enrolment, one completion and one pending assignment this week. */
function weeklyDataset(Course $course): void
{
    enrolLearner($course, 'Yeni Öğrenci', 2, ['last_activity_at' => now()->subDay()]);
    enrolLearner($course, 'Bitiren', 30, ['completed_at' => now()->subDays(3), 'progress' => 100]);
    enrolLearner($course, 'Uyuyan', 30);
    $assignment = Assignment::query()->create(['title' => 'Ödev', 'question' => 'Soru', 'type' => 'text', 'course_id' => $course->id]);
    $assignment->submissions()->create(['user_id' => User::factory()->create()->id, 'answer' => 'x', 'status' => AssignmentStatus::NotGraded]);
}

it('sends instructors a weekly summary on Monday morning, once per ISO week', function () {
    $this->travelTo(now()->parse('2026-12-21 09:00')); // Monday
    weeklyDataset($this->course);
    $draftOnly = userWithRole('instructor');
    Course::factory()->draft()->create()->instructors()->attach($draftOnly);
    $optedOut = userWithRole('instructor');
    $optedOut->update(['email_opt_out' => true]);
    $this->course->instructors()->attach($optedOut);
    $mailer = app(LifecycleMailer::class);

    expect($mailer->sendWeeklySummaries())->toBe(1);
    Mail::assertSent(TemplateMail::class, function ($m) {
        return $m->hasTo($this->instructor->email)
            && str_contains($m->bodyMarkdown, 'Rapor Eğitimi')
            && str_contains($m->bodyMarkdown, __('New enrollments').': **1**')
            && str_contains($m->bodyMarkdown, __('Completions').': **1**')
            && str_contains($m->bodyMarkdown, __('Active learners').': **1**')
            && str_contains($m->bodyMarkdown, __('Inactive for 14+ days').': **1**')
            && str_contains($m->bodyMarkdown, __('Assignments to grade').': **1**')
            && str_contains($m->bodyMarkdown, route('studio.courses.reports', $this->course))
            && $m->unsubscribeUrl !== null;
    });
    Mail::assertNotSent(TemplateMail::class, fn ($m) => $m->hasTo($draftOnly->email) || $m->hasTo($optedOut->email));

    // Not again in the same week, from either path.
    $this->travel(3)->hours();
    expect($mailer->sendWeeklySummaries())->toBe(0);
    $this->travelTo(now()->parse('2026-12-22 10:00'));
    $this->artisan('lms:send-lifecycle-emails', ['--force' => true])->assertSuccessful();
    expect(EmailLog::where('template', 'weekly_summary')->count())->toBe(1);

    // The next Monday it goes out again.
    $this->travelTo(now()->parse('2026-12-28 08:00'));
    $this->artisan('lms:send-lifecycle-emails', ['--force' => true])->assertSuccessful();
    expect(EmailLog::where('template', 'weekly_summary')->where('status', 'sent')->count())->toBe(2);
});

it('does not send the weekly summary outside Monday morning or when disabled', function () {
    $mailer = app(LifecycleMailer::class);

    $this->travelTo(now()->parse('2026-12-21 06:30')); // Monday, too early
    expect($mailer->sendWeeklySummaries())->toBe(0);
    $this->travelTo(now()->parse('2026-12-24 09:00')); // Thursday
    expect($mailer->sendWeeklySummaries())->toBe(0);

    $this->travelTo(now()->parse('2026-12-21 09:00'));
    EmailDefaults::ensure();
    EmailTemplate::where('key', EmailTemplateKey::WeeklySummary->value)->update(['enabled' => false]);
    expect(app(LifecycleMailer::class)->sendWeeklySummaries())->toBe(0);
    Mail::assertNothingSent();
});

it('lets admins edit, preview and test the weekly summary template', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin)->get(route('studio.emails.index'))->assertOk()->assertSee(__('Weekly summary for instructors'));
    $this->get(route('studio.emails.edit', 'weekly_summary'))->assertOk()->assertDontSee('name="delay_days"', false);
    $this->post(route('studio.emails.preview', 'weekly_summary'))->assertOk()->assertSee(__('Quiz answers to review'));
    $this->post(route('studio.emails.test', 'weekly_summary'))->assertSessionHas('success');
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($admin->email) && str_contains($m->bodyMarkdown, __('New enrollments').': **12**'));

    $this->put(route('studio.emails.update', 'weekly_summary'), ['enabled' => 0, 'subject' => 'Özet {{period}}', 'body' => '{{summary}}'])->assertSessionHas('success');
    expect(EmailTemplate::where('key', 'weekly_summary')->first()->enabled)->toBeFalse();
});

it('lets instructors unsubscribe from the weekly summary', function () {
    $url = URL::signedRoute('emails.unsubscribe', ['id' => $this->instructor->id]);
    $this->get($url)->assertOk()->assertSee(__('You will no longer receive reminders, course announcements and weekly summaries by email. Important account emails are still sent.'));
    $this->post($url);
    expect($this->instructor->fresh()->email_opt_out)->toBeTrue();

    $this->travelTo(now()->parse('2026-12-21 09:00'));
    expect(app(LifecycleMailer::class)->sendWeeklySummaries())->toBe(0);
});
