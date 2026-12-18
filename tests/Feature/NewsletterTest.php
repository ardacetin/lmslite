<?php

use App\Mail\TemplateMail;
use App\Models\Course;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Services\NewsletterService;
use App\Support\Settings;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    app(Settings::class)->set(['mail_enabled' => true]);
});

function subscriber(string $email, string $status = NewsletterSubscriber::SUBSCRIBED, ?string $name = null): NewsletterSubscriber
{
    return NewsletterSubscriber::create(['email' => $email, 'name' => $name, 'status' => $status, 'confirmed_at' => now()]);
}

it('asks visitors to confirm before subscribing them', function () {
    $this->post(route('newsletter.subscribe'), ['email' => 'Ayse@Ornek.com'])->assertSessionHas('success');

    $sub = NewsletterSubscriber::firstWhere('email', 'ayse@ornek.com');
    expect($sub->status)->toBe(NewsletterSubscriber::PENDING);
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo('ayse@ornek.com') && str_contains($m->bodyMarkdown, route('newsletter.confirm', $sub->token)));

    $this->get(route('newsletter.confirm', $sub->token))->assertOk()->assertSee(__('You are subscribed'));
    expect($sub->fresh()->status)->toBe(NewsletterSubscriber::SUBSCRIBED);
});

it('subscribes at once when double opt-in is off', function () {
    app(Settings::class)->set(['newsletter_double_opt_in' => false]);
    $this->post(route('newsletter.subscribe'), ['email' => 'ali@ornek.com'])->assertSessionHas('success', __('You are subscribed to the newsletter.'));

    expect(NewsletterSubscriber::firstWhere('email', 'ali@ornek.com')->status)->toBe(NewsletterSubscriber::SUBSCRIBED);
    Mail::assertNothingSent();
});

it('ignores bots that fill the hidden field and validates the address', function () {
    $this->post(route('newsletter.subscribe'), ['email' => 'bot@ornek.com', 'website' => 'http://spam'])->assertSessionHas('success');
    expect(NewsletterSubscriber::count())->toBe(0);

    $this->post(route('newsletter.subscribe'), ['email' => 'not-an-email'])->assertSessionHasErrors('email', null, 'newsletter');
});

it('does not reveal whether an address is already subscribed', function () {
    subscriber('var@ornek.com');
    $this->post(route('newsletter.subscribe'), ['email' => 'var@ornek.com'])
        ->assertSessionHas('success', __('Thanks! Please check your inbox to confirm your subscription.'));
    Mail::assertNothingSent();
});

it('is hidden and closed when the newsletter is turned off', function () {
    app(Settings::class)->set(['newsletter_enabled' => false]);
    $this->get(route('courses.index'))->assertDontSee(route('newsletter.subscribe'));
    $this->post(route('newsletter.subscribe'), ['email' => 'x@ornek.com'])->assertNotFound();
});

it('shows the form in the footer for visitors', function () {
    $this->get(route('courses.index'))->assertSee(route('newsletter.subscribe'))->assertSee(__('Get an email when a new course opens'));
});

it('lets learners subscribe and unsubscribe from account settings without confirming', function () {
    $user = userWithRole();
    $this->actingAs($user)->put(route('settings.newsletter'), ['subscribe' => 1])->assertSessionHas('success');
    $sub = NewsletterSubscriber::firstWhere('email', strtolower($user->email));
    expect($sub->status)->toBe(NewsletterSubscriber::SUBSCRIBED)->and($sub->user_id)->toBe($user->id);
    $this->get(route('settings.profile'))->assertSee(__('You are subscribed to the newsletter.'));

    $this->put(route('settings.newsletter'), ['subscribe' => 0]);
    expect($sub->fresh()->status)->toBe(NewsletterSubscriber::UNSUBSCRIBED);
});

it('subscribes new accounts that tick the box when signing up', function () {
    app(Settings::class)->set(['require_email_verification' => false]);
    $this->post(route('register'), [
        'name' => 'Zeynep Demir', 'email' => 'zeynep@ornek.com', 'password' => 'Gizli-Parola-123', 'password_confirmation' => 'Gizli-Parola-123', 'newsletter' => '1',
    ]);
    expect(NewsletterSubscriber::firstWhere('email', 'zeynep@ornek.com')?->status)->toBe(NewsletterSubscriber::SUBSCRIBED);
});

it('asks before unsubscribing from a link, and supports one-click unsubscribe', function () {
    $sub = subscriber('cikis@ornek.com');
    $this->get(route('newsletter.unsubscribe', $sub->token))->assertOk()->assertSee(__('Unsubscribe from the newsletter'));
    expect($sub->fresh()->isSubscribed())->toBeTrue();

    // RFC 8058 one-click: a POST without a CSRF token.
    $this->post(route('newsletter.unsubscribe', $sub->token))->assertOk()->assertSee(__('You are unsubscribed'));
    expect($sub->fresh()->status)->toBe(NewsletterSubscriber::UNSUBSCRIBED);

    $this->post(route('newsletter.unsubscribe', $sub->token), ['resubscribe' => 1]);
    expect($sub->fresh()->isSubscribed())->toBeTrue();

    $this->get('/newsletter/unsubscribe/'.str_repeat('a', 48))->assertNotFound();
});

it('sends a campaign in batches to subscribed addresses only', function () {
    app(Settings::class)->set(['newsletter_batch_size' => 2]);
    subscriber('a@ornek.com', name: 'Ayşe');
    subscriber('b@ornek.com');
    subscriber('c@ornek.com');
    subscriber('bekleyen@ornek.com', NewsletterSubscriber::PENDING);
    subscriber('cikan@ornek.com', NewsletterSubscriber::UNSUBSCRIBED);

    $admin = userWithRole('admin');
    $this->actingAs($admin)->post(route('studio.newsletter.store'), [
        'subject' => 'Bu ay neler var?', 'body' => "Merhaba {{name}},\n\nYeni içerikler geldi.", 'action' => 'send',
    ])->assertRedirect();

    $campaign = NewsletterCampaign::sole();
    expect($campaign->status)->toBe(NewsletterCampaign::SENDING)->and($campaign->recipients_count)->toBe(3);
    Mail::assertNothingSent();

    $service = app(NewsletterService::class);
    expect($service->processBatch())->toBe(2);
    expect($campaign->fresh()->sent_count)->toBe(2)->and($campaign->fresh()->status)->toBe(NewsletterCampaign::SENDING);

    $service->processBatch();
    expect($campaign->fresh()->status)->toBe(NewsletterCampaign::SENT)->and($campaign->fresh()->sent_count)->toBe(3);

    Mail::assertSentCount(3);
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo('a@ornek.com') && str_starts_with($m->bodyMarkdown, 'Merhaba Ayşe,') && str_contains((string) $m->unsubscribeUrl, '/newsletter/unsubscribe/'));
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo('b@ornek.com') && str_starts_with($m->bodyMarkdown, 'Merhaba,'));
    Mail::assertNotSent(TemplateMail::class, fn ($m) => $m->hasTo('bekleyen@ornek.com') || $m->hasTo('cikan@ornek.com'));

    // Running again sends nothing twice.
    expect($service->processBatch())->toBe(0);
    Mail::assertSentCount(3);
});

it('runs batches from the console command and the open campaign page', function () {
    subscriber('a@ornek.com');
    $campaign = NewsletterCampaign::create(['subject' => 'Haber', 'body' => 'Metin']);
    app(NewsletterService::class)->start($campaign);

    $this->artisan('lms:send-newsletters')->assertSuccessful();
    expect($campaign->fresh()->status)->toBe(NewsletterCampaign::SENT);

    $second = NewsletterCampaign::create(['subject' => 'Haber 2', 'body' => 'Metin']);
    app(NewsletterService::class)->start($second);
    $this->actingAs(userWithRole('moderator'))->postJson(route('studio.newsletter.process', $second))
        ->assertOk()->assertJson(['status' => 'sent', 'sent' => 1, 'total' => 1]);
});

it('waits while mail sending is off', function () {
    subscriber('a@ornek.com');
    $campaign = NewsletterCampaign::create(['subject' => 'Haber', 'body' => 'Metin']);
    app(NewsletterService::class)->start($campaign);
    app(Settings::class)->set(['mail_enabled' => false]);

    expect(app(NewsletterService::class)->processBatch())->toBe(0);
    expect($campaign->fresh()->status)->toBe(NewsletterCampaign::SENDING);
    Mail::assertNothingSent();
});

it('refuses to start sending while mail is off', function () {
    subscriber('a@ornek.com');
    app(Settings::class)->set(['mail_enabled' => false]);
    $this->actingAs(userWithRole('admin'))->post(route('studio.newsletter.store'), ['subject' => 'Haber', 'body' => 'Metin', 'action' => 'send'])
        ->assertSessionHas('error');
    expect(NewsletterCampaign::sole()->status)->toBe(NewsletterCampaign::DRAFT);
});

it('sends scheduled campaigns when they are due', function () {
    subscriber('a@ornek.com');
    $this->actingAs(userWithRole('admin'))->post(route('studio.newsletter.store'), [
        'subject' => 'Planlı', 'body' => 'Metin', 'action' => 'schedule', 'scheduled_at' => now()->addHour()->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors();
    $campaign = NewsletterCampaign::sole();
    expect($campaign->status)->toBe(NewsletterCampaign::SCHEDULED);

    app(NewsletterService::class)->processBatch();
    Mail::assertNothingSent();

    $this->travel(2)->hours();
    app(NewsletterService::class)->processBatch();
    expect($campaign->fresh()->status)->toBe(NewsletterCampaign::SENT);
    Mail::assertSentCount(1);
});

it('can stop a campaign that is sending', function () {
    subscriber('a@ornek.com');
    subscriber('b@ornek.com');
    $campaign = NewsletterCampaign::create(['subject' => 'Haber', 'body' => 'Metin']);
    app(NewsletterService::class)->start($campaign);

    $this->actingAs(userWithRole('admin'))->post(route('studio.newsletter.cancel', $campaign))->assertSessionHas('success');
    expect($campaign->fresh()->status)->toBe(NewsletterCampaign::CANCELLED);
    app(NewsletterService::class)->processBatch();
    Mail::assertNothingSent();
});

it('skips subscribers who unsubscribe while a campaign is sending', function () {
    $sub = subscriber('a@ornek.com');
    $campaign = NewsletterCampaign::create(['subject' => 'Haber', 'body' => 'Metin']);
    app(NewsletterService::class)->start($campaign);
    app(NewsletterService::class)->unsubscribe($sub);

    app(NewsletterService::class)->processBatch();
    Mail::assertNothingSent();
    expect(NewsletterDelivery::sole()->status)->toBe('skipped');
});

it('logs failed deliveries and carries on', function () {
    subscriber('a@ornek.com');
    $campaign = NewsletterCampaign::create(['subject' => 'Haber', 'body' => 'Metin']);
    app(NewsletterService::class)->start($campaign);
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP 550 mailbox unavailable'));

    app(NewsletterService::class)->processBatch();
    expect($campaign->fresh())->failed_count->toBe(1)->status->toBe(NewsletterCampaign::SENT);
    expect(NewsletterDelivery::sole()->error)->toContain('550');
});

it('prepares a draft campaign when a course is published for the first time', function () {
    $course = Course::factory()->draft()->create(['title' => 'Yapay Zekâya Giriş', 'short_introduction' => 'Temel kavramlar.']);
    expect(NewsletterCampaign::count())->toBe(0);

    $admin = userWithRole('admin');
    $this->actingAs($admin)->post(route('studio.courses.publish', $course));

    $campaign = NewsletterCampaign::sole();
    expect($campaign->status)->toBe(NewsletterCampaign::DRAFT)
        ->and($campaign->course_id)->toBe($course->id)
        ->and($campaign->subject)->toBe('Yeni eğitim: Yapay Zekâya Giriş')
        ->and($campaign->body)->toContain(route('courses.show', $course))->toContain('Temel kavramlar.');

    // Unpublishing and publishing again does not make a second one.
    $this->post(route('studio.courses.unpublish', $course));
    $this->post(route('studio.courses.publish', $course));
    expect(NewsletterCampaign::count())->toBe(1);
});

it('sends the new course email automatically when set to', function () {
    app(Settings::class)->set(['newsletter_new_course' => 'send']);
    subscriber('a@ornek.com');
    $course = Course::factory()->draft()->create();
    $this->actingAs(userWithRole('admin'))->post(route('studio.courses.publish', $course));

    expect(NewsletterCampaign::sole()->status)->toBe(NewsletterCampaign::SENDING);
    app(NewsletterService::class)->processBatch();
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo('a@ornek.com'));
});

it('does nothing on publish when the new course email is off', function () {
    app(Settings::class)->set(['newsletter_new_course' => 'off']);
    $course = Course::factory()->draft()->create();
    $this->actingAs(userWithRole('admin'))->post(route('studio.courses.publish', $course));
    expect(NewsletterCampaign::count())->toBe(0);
});

it('does not announce an old course put back online', function () {
    $course = Course::factory()->draft()->create(['published_at' => now()->subMonths(3)]);
    $this->actingAs(userWithRole('admin'))->post(route('studio.courses.publish', $course));
    expect(NewsletterCampaign::count())->toBe(0);
});

it('lets staff manage subscribers', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin)->post(route('studio.newsletter.subscribers.store'), [
        'emails' => "ayse@ornek.com\nMehmet Kaya <mehmet@ornek.com>\nzeynep@ornek.com, Zeynep Demir\nbozuk-adres\nAYSE@ornek.com",
        'consent' => '1',
    ])->assertSessionHas('success');

    expect(NewsletterSubscriber::subscribed()->count())->toBe(3)
        ->and(NewsletterSubscriber::firstWhere('email', 'mehmet@ornek.com')->name)->toBe('Mehmet Kaya')
        ->and(NewsletterSubscriber::firstWhere('email', 'zeynep@ornek.com')->name)->toBe('Zeynep Demir');
    Mail::assertNothingSent();

    $this->post(route('studio.newsletter.subscribers.store'), ['emails' => 'x@ornek.com'])->assertSessionHasErrors('consent');

    $this->get(route('studio.newsletter.subscribers'))->assertOk()->assertSee('mehmet@ornek.com');
    $this->get(route('studio.newsletter.subscribers.export'))->assertOk()->assertDownload();

    $sub = NewsletterSubscriber::firstWhere('email', 'ayse@ornek.com');
    $this->post(route('studio.newsletter.subscribers.toggle', $sub));
    expect($sub->fresh()->status)->toBe(NewsletterSubscriber::UNSUBSCRIBED);
    $this->delete(route('studio.newsletter.subscribers.destroy', $sub));
    expect(NewsletterSubscriber::find($sub->id))->toBeNull();
});

it('saves settings and previews campaigns', function () {
    $admin = userWithRole('admin');
    $this->actingAs($admin)->put(route('studio.newsletter.settings.update'), [
        'newsletter_enabled' => '1', 'newsletter_double_opt_in' => '0', 'newsletter_batch_size' => 25, 'newsletter_new_course' => 'send',
        'newsletter_new_course_subject' => 'Yeni: {{course}}', 'newsletter_new_course_body' => 'Bakın: {{course_url}}',
    ])->assertSessionHas('success');
    expect(setting('newsletter_batch_size'))->toBe('25')->and(setting('newsletter_double_opt_in'))->toBeFalse()->and(setting('newsletter_new_course'))->toBe('send');

    $this->post(route('studio.newsletter.preview'), ['subject' => 'Konu', 'body' => "Merhaba {{name}},\n\n**Kalın**"])
        ->assertOk()->assertSee('<strong>Kalın</strong>', false)->assertSee($admin->name);
});

it('sends a test to the editor only', function () {
    subscriber('a@ornek.com');
    $admin = userWithRole('admin');
    $this->actingAs($admin)->post(route('studio.newsletter.store'), ['subject' => 'Deneme', 'body' => 'Metin', 'action' => 'test'])->assertSessionHas('success');
    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($admin->email) && str_starts_with($m->subjectLine, '[TEST]'));
    Mail::assertNotSent(TemplateMail::class, fn ($m) => $m->hasTo('a@ornek.com'));
    expect(NewsletterCampaign::sole()->status)->toBe(NewsletterCampaign::DRAFT);
});

it('keeps the newsletter panel to moderators and administrators', function () {
    $this->actingAs(userWithRole('instructor'))->get(route('studio.newsletter.index'))->assertForbidden();
    $this->actingAs(userWithRole())->get(route('studio.newsletter.index'))->assertForbidden();

    $campaign = NewsletterCampaign::create(['subject' => 'Haber', 'body' => 'Metin']);
    $this->actingAs(userWithRole('moderator'))->get(route('studio.newsletter.index'))->assertOk()->assertSee('Haber');
    $this->get(route('studio.newsletter.edit', $campaign))->assertOk();
    $this->get(route('studio.newsletter.settings'))->assertOk();
    $this->get(route('studio.newsletter.create'))->assertOk();
});

it('shows a sent campaign with its numbers', function () {
    subscriber('a@ornek.com');
    $campaign = NewsletterCampaign::create(['subject' => 'Gönderilmiş', 'body' => 'Metin']);
    app(NewsletterService::class)->start($campaign);
    app(NewsletterService::class)->processBatch();

    $this->actingAs(userWithRole('admin'))->get(route('studio.newsletter.show', $campaign))->assertOk()->assertSee(__('Sent'))->assertSee('Gönderilmiş');
    $this->put(route('studio.newsletter.update', $campaign), ['subject' => 'Değişti', 'body' => 'X'])->assertStatus(422);
});
