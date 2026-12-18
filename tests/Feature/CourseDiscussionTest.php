<?php

use App\Mail\TemplateMail;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\EmailLog;
use App\Models\LessonQuestion;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->withoutDefer();

    $this->instructor = userWithRole('instructor');
    $this->course = Course::factory()->withLessons(1, 2)->create(['title' => 'Duyurulu Eğitim']);
    $this->course->instructors()->attach($this->instructor);
    $this->lesson = $this->course->firstLesson();

    $this->learner = userWithRole();
    $this->learner->enrollments()->create(['course_id' => $this->course->id]);
    $this->classmate = userWithRole();
    $this->classmate->enrollments()->create(['course_id' => $this->course->id]);
    $this->outsider = userWithRole();
});

function postAnnouncement(Course $course, array $data = [])
{
    return test()->post(route('studio.courses.announcements.store', $course), $data + [
        'title' => 'Cuma canlı ders',
        'body' => '<p>Cuma 20:00 canlı derste görüşelim.</p>',
        'send_email' => '1',
    ]);
}

function askQuestion(Course $course, $lesson, string $body = 'Bu kısmı anlamadım.')
{
    return test()->post(route('lessons.questions.store', [$course, $lesson]), ['body' => $body]);
}

/* -------------------------------------------------------------- announcements */

it('lets the course team post an announcement and notifies enrolled learners only', function () {
    $this->actingAs($this->instructor);
    postAnnouncement($this->course)->assertRedirect(route('studio.courses.announcements.index', $this->course));

    $announcement = CourseAnnouncement::sole();
    expect($announcement->user_id)->toBe($this->instructor->id);

    foreach ([$this->learner, $this->classmate] as $user) {
        $notification = $user->notifications()->sole();
        expect($notification->data['title'])->toBe('New announcement in :course: :title')
            ->and($notification->data['url'])->toBe($announcement->url());
    }
    expect($this->outsider->notifications()->count())->toBe(0)
        ->and($this->instructor->notifications()->count())->toBe(0);
});

it('emails the announcement when asked, skipping learners who unsubscribed', function () {
    app(Settings::class)->set(['mail_enabled' => true]);
    $this->classmate->update(['email_opt_out' => true]);

    $this->actingAs($this->instructor);
    postAnnouncement($this->course, ['body' => '<p>İlk paragraf</p><p>İkinci <strong>paragraf</strong></p>']);

    Mail::assertSent(TemplateMail::class, 1);
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($this->learner->email)
        && str_contains($m->subjectLine, 'Cuma canlı ders')
        && str_contains($m->bodyMarkdown, "İlk paragraf\n\nİkinci paragraf")
        && $m->unsubscribeUrl !== null);
    expect(EmailLog::where('template', 'course_announcement')->where('status', 'sent')->count())->toBe(1);
});

it('does not email the announcement when the box is unticked', function () {
    app(Settings::class)->set(['mail_enabled' => true]);
    $this->actingAs($this->instructor);
    postAnnouncement($this->course, ['send_email' => null]);

    Mail::assertNothingSent();
    expect($this->learner->notifications()->count())->toBe(1);
});

it('sanitizes the announcement body', function () {
    $this->actingAs($this->instructor);
    postAnnouncement($this->course, ['body' => '<p>Merhaba<script>alert(1)</script><img src=x onerror="alert(2)"></p>'])->assertSessionHasNoErrors();

    expect(CourseAnnouncement::sole()->body)->not->toContain('<script')->not->toContain('onerror');

    $this->actingAs($this->learner)->get(route('courses.announcements', $this->course))
        ->assertOk()->assertSee('Merhaba')->assertDontSee('<script>alert(1)</script>', false);
});

it('rejects an announcement without text', function () {
    $this->actingAs($this->instructor);
    postAnnouncement($this->course, ['body' => '<p><script>x</script></p>'])->assertSessionHasErrors('body');
    expect(CourseAnnouncement::count())->toBe(0);
});

it('lets the course team edit and delete announcements', function () {
    $announcement = $this->course->announcements()->create(['title' => 'Eski başlık', 'body' => '<p>Metin</p>']);
    $this->actingAs($this->instructor);

    $this->get(route('studio.announcements.edit', $announcement))->assertOk()->assertSee('Eski başlık');
    $this->put(route('studio.announcements.update', $announcement), ['title' => 'Yeni başlık', 'body' => '<p>Yeni metin</p>'])->assertSessionHasNoErrors();
    expect($announcement->fresh()->title)->toBe('Yeni başlık');
    // Editing does not notify anyone again.
    expect($this->learner->notifications()->count())->toBe(0);

    $this->delete(route('studio.announcements.destroy', $announcement))->assertRedirect();
    expect(CourseAnnouncement::count())->toBe(0);
});

it('keeps announcement management away from other instructors and learners', function () {
    $announcement = $this->course->announcements()->create(['title' => 'Başlık', 'body' => '<p>Metin</p>']);
    $other = userWithRole('instructor');

    foreach ([$other, $this->learner] as $user) {
        $this->actingAs($user);
        $this->get(route('studio.courses.announcements.index', $this->course))->assertForbidden();
        postAnnouncement($this->course)->assertForbidden();
        $this->get(route('studio.announcements.edit', $announcement))->assertForbidden();
        $this->put(route('studio.announcements.update', $announcement), ['title' => 'X', 'body' => '<p>X</p>'])->assertForbidden();
        $this->delete(route('studio.announcements.destroy', $announcement))->assertForbidden();
    }
    expect($announcement->fresh()->title)->toBe('Başlık');

    $moderator = userWithRole('moderator');
    $this->actingAs($moderator)->get(route('studio.courses.announcements.index', $this->course))->assertOk();
});

it('shows announcements only to enrolled learners and the course team', function () {
    $this->course->announcements()->create(['title' => 'GİZLİ-DUYURU', 'body' => '<p>GİZLİ-METİN</p>']);

    $this->get(route('courses.announcements', $this->course))->assertRedirect(route('login'));
    $this->get(route('courses.show', $this->course))->assertOk()->assertDontSee('GİZLİ-DUYURU');

    $this->actingAs($this->outsider);
    $this->get(route('courses.announcements', $this->course))->assertForbidden();
    $this->get(route('courses.show', $this->course))->assertOk()->assertDontSee('GİZLİ-DUYURU');
    $this->actingAs(userWithRole('instructor'))->get(route('courses.announcements', $this->course))->assertForbidden();

    $this->actingAs($this->learner);
    $this->get(route('courses.show', $this->course))->assertOk()->assertSee('GİZLİ-DUYURU');
    $this->get(route('courses.announcements', $this->course))->assertOk()->assertSee('GİZLİ-DUYURU')->assertSee('GİZLİ-METİN');

    $this->actingAs($this->instructor)->get(route('courses.announcements', $this->course))->assertOk()->assertSee('GİZLİ-METİN');
});

/* ------------------------------------------------------------------ lesson Q&A */

it('lets enrolled learners ask and notifies the course instructors', function () {
    $this->actingAs($this->learner);
    askQuestion($this->course, $this->lesson)->assertSessionHasNoErrors()->assertRedirect();

    $question = LessonQuestion::sole();
    expect($question->from_team)->toBeFalse()
        ->and($question->course_id)->toBe($this->course->id);

    $notification = $this->instructor->notifications()->sole();
    expect($notification->data['title'])->toBe(':name asked a question in ":lesson"')
        ->and($notification->data['url'])->toBe($question->url());
    expect($this->classmate->notifications()->count())->toBe(0);

    $this->get(route('lessons.show', [$this->course, $this->lesson]))->assertOk()->assertSee('Bu kısmı anlamadım.');
});

it('notifies the asker when someone else replies, and marks instructor replies', function () {
    $question = LessonQuestion::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson->id, 'user_id' => $this->learner->id, 'body' => 'Soru']);

    $this->actingAs($this->learner)->post(route('questions.replies.store', $question), ['body' => 'Kendi ekim'])->assertSessionHasNoErrors();
    expect($this->learner->notifications()->count())->toBe(0);

    $this->actingAs($this->classmate)->post(route('questions.replies.store', $question), ['body' => 'Arkadaş yanıtı']);
    $this->actingAs($this->instructor)->post(route('questions.replies.store', $question), ['body' => 'Eğitmen yanıtı']);

    expect($this->learner->notifications()->count())->toBe(2)
        ->and($this->learner->notifications()->first()->data['title'])->toBe(':name replied to your question in ":lesson"');
    expect($question->replies()->pluck('from_team', 'body')->all())->toBe(['Kendi ekim' => false, 'Arkadaş yanıtı' => false, 'Eğitmen yanıtı' => true]);

    $this->actingAs($this->learner)->get(route('lessons.show', [$this->course, $this->lesson]))->assertSee(__('Instructor'));
});

it('keeps lesson questions away from outsiders, guests and other instructors', function () {
    $question = LessonQuestion::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson->id, 'user_id' => $this->learner->id, 'body' => 'GİZLİ-SORU']);
    $this->lesson->update(['include_in_preview' => true]);

    $this->get(route('lessons.show', [$this->course, $this->lesson]))->assertDontSee('GİZLİ-SORU');
    $this->post(route('lessons.questions.store', [$this->course, $this->lesson]), ['body' => 'x'])->assertRedirect(route('login'));

    // The free preview is open to everyone signed in, but the discussion is not.
    $this->actingAs($this->outsider);
    $this->get(route('lessons.show', [$this->course, $this->lesson]))->assertOk()->assertDontSee('GİZLİ-SORU');
    askQuestion($this->course, $this->lesson)->assertForbidden();
    $this->post(route('questions.replies.store', $question), ['body' => 'x'])->assertForbidden();

    $other = userWithRole('instructor');
    $this->actingAs($other);
    $this->get(route('studio.courses.questions', $this->course))->assertForbidden();
    $this->post(route('questions.resolve', $question))->assertForbidden();
    $this->delete(route('questions.destroy', $question))->assertForbidden();

    expect(LessonQuestion::count())->toBe(1)->and($question->replies()->count())->toBe(0);
});

it('keeps learners from asking about lessons that are still locked', function () {
    $this->course->update(['enforce_lesson_completion' => true]);
    $second = $this->course->orderedLessons()->last();

    $this->actingAs($this->learner);
    askQuestion($this->course, $second)->assertForbidden();
    askQuestion($this->course, $this->lesson)->assertRedirect();
});

it('lets authors edit and delete only their own posts', function () {
    $question = LessonQuestion::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson->id, 'user_id' => $this->learner->id, 'body' => 'Soru']);
    $reply = $question->replies()->create(['user_id' => $this->classmate->id, 'body' => 'Yanıt']);

    $this->actingAs($this->classmate);
    $this->put(route('questions.update', $question), ['body' => 'Değişti'])->assertForbidden();
    $this->delete(route('questions.destroy', $question))->assertForbidden();
    $this->post(route('questions.resolve', $question))->assertForbidden();
    $this->put(route('question-replies.update', $reply), ['body' => 'Yanıt düzeltildi'])->assertRedirect();
    expect($reply->fresh()->body)->toBe('Yanıt düzeltildi');

    $this->actingAs($this->learner);
    $this->put(route('question-replies.update', $reply), ['body' => 'X'])->assertForbidden();
    $this->delete(route('question-replies.destroy', $reply))->assertForbidden();
    $this->put(route('questions.update', $question), ['body' => 'Soru düzeltildi'])->assertRedirect();
    expect($question->fresh()->body)->toBe('Soru düzeltildi');

    $this->delete(route('questions.destroy', $question))->assertRedirect();
    expect(LessonQuestion::count())->toBe(0);
});

it('lets the course team and moderators resolve and delete any post', function () {
    $question = LessonQuestion::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson->id, 'user_id' => $this->learner->id, 'body' => 'Soru']);
    $reply = $question->replies()->create(['user_id' => $this->classmate->id, 'body' => 'Yanıt']);

    $this->actingAs($this->instructor);
    $this->post(route('questions.resolve', $question))->assertRedirect();
    expect($question->fresh()->resolved_at)->not->toBeNull();
    $this->post(route('questions.resolve', $question));
    expect($question->fresh()->resolved_at)->toBeNull();
    $this->delete(route('question-replies.destroy', $reply))->assertRedirect();
    expect($question->replies()->count())->toBe(0);

    $this->actingAs(userWithRole('moderator'))->delete(route('questions.destroy', $question))->assertRedirect();
    expect(LessonQuestion::count())->toBe(0);
});

it('escapes question bodies and keeps their line breaks', function () {
    $this->actingAs($this->learner);
    askQuestion($this->course, $this->lesson, "Birinci satır\n<script>alert('x')</script><b>kalın</b>");

    $this->get(route('lessons.show', [$this->course, $this->lesson]))->assertOk()
        ->assertDontSee("<script>alert('x')</script>", false)
        ->assertDontSee('<b>kalın</b>', false)
        ->assertSee('&lt;b&gt;kalın&lt;/b&gt;', false)
        ->assertSee("Birinci satır\n", false);
});

it('validates the length of questions and replies', function () {
    $this->actingAs($this->learner);
    askQuestion($this->course, $this->lesson, str_repeat('a', LessonQuestion::MAX_LENGTH + 1))->assertSessionHasErrors('body');
    askQuestion($this->course, $this->lesson, '   ')->assertSessionHasErrors('body');
    expect(LessonQuestion::count())->toBe(0);
});

it('throttles posting', function () {
    $this->actingAs($this->learner);
    foreach (range(1, 10) as $i) {
        askQuestion($this->course, $this->lesson, "Soru $i")->assertRedirect();
    }
    askQuestion($this->course, $this->lesson, 'Bir soru daha')->assertTooManyRequests();
});

it('closes the lesson Q&A when the course turns it off', function () {
    LessonQuestion::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson->id, 'user_id' => $this->learner->id, 'body' => 'KAPALI-SORU']);
    $this->course->update(['questions_open' => false]);

    $this->actingAs($this->learner);
    $this->get(route('lessons.show', [$this->course, $this->lesson]))->assertOk()->assertDontSee('KAPALI-SORU')->assertDontSee(__('Ask a question'));
    askQuestion($this->course, $this->lesson)->assertForbidden();

    $this->actingAs($this->instructor)->get(route('studio.courses.questions', $this->course))->assertOk()->assertSee('KAPALI-SORU');
});

it('saves the Q&A switch in the course settings', function () {
    $this->actingAs($this->instructor)->put(route('studio.courses.settings.update', $this->course), ['questions_open' => '0'])->assertSessionHasNoErrors();
    expect($this->course->fresh()->questions_open)->toBeFalse();
    expect(Course::factory()->create()->fresh()->questions_open)->toBeTrue();
});

it('lists unanswered questions first in the studio', function () {
    $make = fn (string $body, array $attrs = []) => LessonQuestion::create(['course_id' => $this->course->id, 'lesson_id' => $this->lesson->id, 'user_id' => $this->learner->id, 'body' => $body] + $attrs);
    $answered = $make('YANITLANDI');
    $answered->replies()->create(['user_id' => $this->instructor->id, 'body' => 'Cevap', 'from_team' => true]);
    $make('ÇÖZÜLDÜ', ['resolved_at' => now()]);
    $this->travel(-1)->days();
    $make('BEKLİYOR');
    $this->travelBack();

    $this->actingAs($this->instructor);
    $this->get(route('studio.courses.questions', $this->course))->assertOk()->assertSeeInOrder(['BEKLİYOR', 'YANITLANDI', 'ÇÖZÜLDÜ']);
    $this->get(route('studio.courses.questions', [$this->course, 'status' => 'unanswered']))->assertOk()
        ->assertSee('BEKLİYOR')->assertDontSee('YANITLANDI')->assertDontSee('ÇÖZÜLDÜ');
});
