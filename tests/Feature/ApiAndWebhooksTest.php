<?php

use App\Enums\AssignmentStatus;
use App\Enums\AssignmentType;
use App\Enums\QuizSubmissionStatus;
use App\Events\AssignmentGraded;
use App\Events\QuizSubmitted;
use App\Mail\TemplateMail;
use App\Models\ApiToken;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Services\CertificateService;
use App\Services\EnrollmentService;
use App\Services\ProgressService;
use App\Services\Webhooks\UrlGuard;
use App\Services\Webhooks\WebhookDispatcher;
use App\Support\Settings;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** A plain API token with the given abilities. */
function apiToken(array $abilities = ['read'], array $attributes = []): string
{
    [$token, $plain] = ApiToken::issue('Test', $abilities, null, null);
    if ($attributes) {
        $token->forceFill($attributes)->save();
    }

    return $plain;
}

/** Hosts resolve to these addresses instead of asking DNS. */
function fakeDns(array $ips = ['93.184.216.34']): void
{
    test()->partialMock(UrlGuard::class, fn ($mock) => $mock->shouldReceive('lookup')->andReturn($ips));
}

function webhook(array $events, array $attributes = []): Webhook
{
    return Webhook::query()->create([
        'url' => 'https://hooks.example.com/lms',
        'secret' => 'whsec_test',
        'events' => $events,
        ...$attributes,
    ]);
}

/** Decoded bodies of the webhook requests sent so far, for one event. */
function sentEvents(string $event): array
{
    return Http::recorded()
        ->filter(fn ($pair) => $pair[0]->header('X-LMS-Event')[0] === $event)
        ->map(fn ($pair) => json_decode($pair[0]->body(), true))
        ->values()->all();
}

/* -------------------------------------------------------------- authentication */

it('refuses requests without a valid token with a JSON error', function (?string $header, string $code) {
    $request = $header ? $this->withHeader('Authorization', $header) : $this;

    $request->getJson('/api/v1/users')
        ->assertStatus(401)
        ->assertExactJson(['error' => ['code' => $code, 'message' => $code === 'unauthenticated' ? 'A valid API token is required.' : 'The API token is not valid.']]);
})->with([
    'missing' => [null, 'unauthenticated'],
    'wrong' => ['Bearer lms_'.str_repeat('x', 40), 'invalid_token'],
    'not a bearer token' => ['Basic dXNlcjpwYXNz', 'unauthenticated'],
    'other format' => ['Bearer abc', 'invalid_token'],
]);

it('refuses revoked and expired tokens', function () {
    $revoked = apiToken(['read'], ['revoked_at' => now()]);
    $expired = apiToken(['read'], ['expires_at' => now()->subMinute()]);
    $valid = apiToken(['read'], ['expires_at' => now()->addDay()]);

    $this->withToken($revoked)->getJson('/api/v1/users')->assertStatus(401)->assertJsonPath('error.code', 'token_revoked');
    $this->withToken($expired)->getJson('/api/v1/users')->assertStatus(401)->assertJsonPath('error.code', 'token_expired');
    $this->withToken($valid)->getJson('/api/v1/users')->assertOk();
});

it('enforces token abilities', function () {
    $course = Course::factory()->create();
    $user = User::factory()->create();

    $this->withToken(apiToken(['read']))->postJson("/api/v1/courses/{$course->id}/enrollments", ['user_id' => $user->id])
        ->assertForbidden()->assertJsonPath('error.code', 'insufficient_ability');
    $this->withToken(apiToken(['write']))->getJson('/api/v1/courses')
        ->assertForbidden()->assertJsonPath('error.code', 'insufficient_ability');
    expect(Enrollment::count())->toBe(0);
});

it('stores only a hash of the token and records its use at most once a minute', function () {
    $this->freezeSecond();
    [$token, $plain] = ApiToken::issue('HR', ['read'], null, null);

    expect($plain)->toStartWith('lms_')->toHaveLength(44)
        ->and($token->token_hash)->toBe(hash('sha256', $plain))
        ->and(DB::table('api_tokens')->where('token_hash', $plain)->exists())->toBeFalse();

    $this->withToken($plain)->getJson('/api/v1/courses')->assertOk();
    expect($token->fresh()->last_used_at->equalTo(now()))->toBeTrue();

    $this->travel(30)->seconds();
    $this->withToken($plain)->getJson('/api/v1/courses')->assertOk();
    expect($token->fresh()->last_used_at->equalTo(now()->subSeconds(30)))->toBeTrue();

    $this->travel(31)->seconds();
    $this->withToken($plain)->getJson('/api/v1/courses')->assertOk();
    expect($token->fresh()->last_used_at->equalTo(now()))->toBeTrue();
});

it('rate limits each token to 120 requests a minute', function () {
    $token = apiToken();
    for ($i = 0; $i < 120; $i++) {
        $this->withToken($token)->getJson('/api/v1/courses?per_page=1')->assertOk();
    }

    $this->withToken($token)->getJson('/api/v1/courses')
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'rate_limited')
        ->assertHeader('Retry-After');
    // Another token has its own allowance.
    $this->withToken(apiToken())->getJson('/api/v1/courses')->assertOk();
});

it('runs without sessions, cookies or CSRF', function () {
    $course = Course::factory()->create();
    $user = User::factory()->create();

    $response = $this->withToken(apiToken(['write']))->postJson("/api/v1/courses/{$course->id}/enrollments", ['user_id' => $user->id])
        ->assertCreated();

    expect($response->headers->getCookies())->toBe([]);
});

it('answers unknown resources and routes with the JSON error shape', function () {
    $token = apiToken();

    $this->withToken($token)->getJson('/api/v1/users/999999')->assertNotFound()
        ->assertExactJson(['error' => ['code' => 'not_found', 'message' => 'The resource was not found.']]);
    $this->withToken($token)->getJson('/api/v1/courses/999999')->assertNotFound()->assertJsonPath('error.code', 'not_found');
    $this->withToken($token)->getJson('/api/v1/nothing-here')->assertNotFound()->assertJsonPath('error.code', 'not_found');
});

/* ---------------------------------------------------------------------- users */

it('lists users with filters and pagination and never exposes secrets', function () {
    $this->freezeSecond();
    $old = User::factory()->create(['email' => 'old@example.com', 'updated_at' => now()->subDays(10)]);
    $old->assignRole('student');
    User::factory()->count(3)->create();
    $token = apiToken();

    $response = $this->withToken($token)->getJson('/api/v1/users?per_page=2')->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'name', 'username', 'email', 'headline', 'locale', 'roles', 'is_active', 'email_verified_at', 'created_at', 'updated_at']],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'per_page', 'total', 'last_page'],
        ])
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.total', 4);

    $json = $response->getContent();
    foreach (['password', 'remember_token', 'token_hash', 'two_factor'] as $secret) {
        expect($json)->not->toContain($secret);
    }
    expect($response->json('data.0.created_at'))->toBe(now()->toIso8601String());

    $this->withToken($token)->getJson('/api/v1/users?page=2&per_page=2')->assertJsonPath('meta.current_page', 2)->assertJsonCount(2, 'data');
    $this->withToken($token)->getJson('/api/v1/users?email=OLD@example.com')->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $old->id)->assertJsonPath('data.0.roles', ['student']);
    $this->withToken($token)->getJson('/api/v1/users?updated_since='.urlencode(now()->subDay()->toIso8601String()))
        ->assertJsonPath('meta.total', 3)->assertJsonMissing(['id' => $old->id]);

    $this->withToken($token)->getJson('/api/v1/users?per_page=101')->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')->assertJsonStructure(['error' => ['details' => ['per_page']]]);
    $this->withToken($token)->getJson('/api/v1/users?updated_since=yesterday-ish')->assertStatus(422);
});

it('shows one user', function () {
    $user = userWithRole('instructor');

    $this->withToken(apiToken())->getJson("/api/v1/users/{$user->id}")->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonMissingPath('data.password');
});

it('creates learners with the write ability and can send the welcome email', function () {
    Mail::fake();
    app(Settings::class)->set(['mail_enabled' => true]);
    $token = apiToken(['write']);

    $this->withToken($token)->postJson('/api/v1/users', ['name' => 'Ayşe Yılmaz', 'email' => ' AYSE@example.com ', 'send_welcome' => true])
        ->assertCreated()
        ->assertJsonPath('data.email', 'ayse@example.com')
        ->assertJsonPath('data.roles', ['student'])
        ->assertJsonPath('meta.welcome_email_sent', true);

    $user = User::where('email', 'ayse@example.com')->firstOrFail();
    expect($user->hasRole('student'))->toBeTrue()->and($user->email_verified_at)->not->toBeNull();
    Mail::assertSent(TemplateMail::class, fn (TemplateMail $mail) => $mail->hasTo('ayse@example.com'));

    $this->withToken($token)->postJson('/api/v1/users', ['name' => 'Kopya', 'email' => 'ayse@example.com'])
        ->assertStatus(422)->assertJsonStructure(['error' => ['details' => ['email']]]);
    $this->withToken($token)->postJson('/api/v1/users', ['name' => 'Sessiz', 'email' => 'sessiz@example.com'])
        ->assertCreated()->assertJsonPath('meta.welcome_email_sent', null);
    Mail::assertSentCount(1);
});

it('reports a user\'s progress per course', function () {
    $user = User::factory()->create();
    [$a, $b] = Course::factory()->withLessons(1, 2)->count(2)->create();
    app(EnrollmentService::class)->enroll($user, $a);
    app(EnrollmentService::class)->enroll($user, $b);
    app(ProgressService::class)->markComplete($user, $a->orderedLessons()->first());

    $this->withToken(apiToken())->getJson("/api/v1/users/{$user->id}/progress")->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.course.id', $a->id)
        ->assertJsonPath('data.0.progress', 50)
        ->assertJsonPath('data.0.completed', false)
        ->assertJsonPath('data.1.progress', 0);
});

/* -------------------------------------------------------------------- courses */

it('lists courses and shows one with its outline', function () {
    $course = Course::factory()->withLessons(2, 2)->create();
    Course::factory()->draft()->create();
    $token = apiToken();

    $this->withToken($token)->getJson('/api/v1/courses')->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonMissingPath('data.0.chapters');
    $this->withToken($token)->getJson('/api/v1/courses?published=0')->assertJsonCount(1, 'data');

    $this->withToken($token)->getJson("/api/v1/courses/{$course->id}")->assertOk()
        ->assertJsonPath('data.id', $course->id)
        ->assertJsonPath('data.lessons_count', 4)
        ->assertJsonCount(2, 'data.chapters')
        ->assertJsonPath('data.chapters.0.title', 'Chapter 1')
        ->assertJsonPath('data.chapters.0.lessons.1.title', 'Lesson 1.2')
        ->assertJsonStructure(['data' => ['chapters' => [['id', 'title', 'position', 'lessons' => [['id', 'title', 'slug', 'position']]]]]]);
});

/* ---------------------------------------------------------------- enrollments */

it('lists enrollments of a course with progress and completion', function () {
    $course = Course::factory()->withLessons(1, 1)->create();
    [$done, $started] = User::factory()->count(2)->create();
    app(EnrollmentService::class)->enroll($done, $course);
    app(EnrollmentService::class)->enroll($started, $course);
    app(ProgressService::class)->markComplete($done, $course->orderedLessons()->first());
    $token = apiToken();

    $this->withToken($token)->getJson("/api/v1/courses/{$course->id}/enrollments")->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.user.email', $done->email)
        ->assertJsonPath('data.0.progress', 100)
        ->assertJsonPath('data.0.completed', true)
        ->assertJsonPath('data.1.completed_at', null);
    expect($this->withToken($token)->getJson("/api/v1/courses/{$course->id}/enrollments")->json('data.0.completed_at'))
        ->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/');

    $this->withToken($token)->getJson("/api/v1/courses/{$course->id}/enrollments?completed=1")->assertJsonCount(1, 'data')->assertJsonPath('data.0.user.id', $done->id);
    $this->withToken($token)->getJson("/api/v1/courses/{$course->id}/enrollments?completed=0")->assertJsonCount(1, 'data')->assertJsonPath('data.0.user.id', $started->id);
});

it('enrolls by user id or email and removes enrollments', function () {
    $course = Course::factory()->withLessons()->create();
    $byId = User::factory()->create();
    $byEmail = User::factory()->create(['email' => 'mail@example.com']);
    $token = apiToken(['write']);

    $this->withToken($token)->postJson("/api/v1/courses/{$course->id}/enrollments", ['user_id' => $byId->id])
        ->assertCreated()->assertJsonPath('data.user.id', $byId->id)->assertJsonPath('data.course.id', $course->id);
    $this->withToken($token)->postJson("/api/v1/courses/{$course->id}/enrollments", ['user_id' => $byId->id])->assertOk();
    $this->withToken($token)->postJson("/api/v1/courses/{$course->id}/enrollments", ['email' => 'mail@example.com'])->assertCreated();
    expect($course->fresh()->enrollments_count)->toBe(2);

    $this->withToken($token)->postJson("/api/v1/courses/{$course->id}/enrollments", [])->assertStatus(422);
    $this->withToken($token)->postJson("/api/v1/courses/{$course->id}/enrollments", ['email' => 'nobody@example.com'])->assertStatus(422);
    $this->withToken($token)->postJson('/api/v1/courses/999999/enrollments', ['user_id' => $byId->id])->assertNotFound();

    $this->withToken($token)->deleteJson("/api/v1/courses/{$course->id}/enrollments/{$byEmail->id}")->assertNoContent();
    expect($byEmail->isEnrolledIn($course))->toBeFalse()->and($course->fresh()->enrollments_count)->toBe(1);
    $this->withToken($token)->deleteJson("/api/v1/courses/{$course->id}/enrollments/{$byEmail->id}")->assertNotFound()->assertJsonPath('error.code', 'not_found');
    $this->withToken(apiToken(['read']))->deleteJson("/api/v1/courses/{$course->id}/enrollments/{$byId->id}")->assertForbidden();
    expect($byId->isEnrolledIn($course))->toBeTrue();
});

/* --------------------------------------------------------------- certificates */

it('lists certificates filtered by user and course', function () {
    [$a, $b] = Course::factory()->count(2)->create();
    [$ali, $ayse] = User::factory()->count(2)->create();
    $certificates = app(CertificateService::class);
    $certificates->issue($ali, $a);
    $certificates->issue($ali, $b);
    $certificates->issue($ayse, $a);
    $token = apiToken();

    $this->withToken($token)->getJson('/api/v1/certificates')->assertOk()->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data' => [['id', 'uuid', 'user' => ['id', 'name', 'email'], 'course' => ['id', 'title'], 'issue_date', 'expiry_date', 'published', 'url']]]);
    $this->withToken($token)->getJson("/api/v1/certificates?user_id={$ali->id}")->assertJsonCount(2, 'data');
    $this->withToken($token)->getJson("/api/v1/certificates?user_id={$ali->id}&course_id={$a->id}")->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.issue_date', now()->toDateString());
});

/* ------------------------------------------------------------------- webhooks */

it('signs deliveries with the hook secret', function () {
    fakeDns();
    Http::fake(['*' => Http::response('ok', 200)]);
    $hook = webhook(['user.created']);

    $delivery = app(WebhookDispatcher::class)->deliver($hook, 'user.created', ['user' => ['id' => 1]]);

    Http::assertSent(function (HttpRequest $request) use ($delivery) {
        $body = $request->body();
        $payload = json_decode($body, true);

        return $request->url() === 'https://hooks.example.com/lms'
            && $request->method() === 'POST'
            && $request->header('X-LMS-Signature')[0] === 'sha256='.hash_hmac('sha256', $body, 'whsec_test')
            && $request->header('X-LMS-Event')[0] === 'user.created'
            && $request->header('X-LMS-Delivery')[0] === $delivery->uuid
            && array_keys($payload) === ['id', 'event', 'created_at', 'data']
            && $payload['id'] === $delivery->uuid
            && $payload['data'] === ['user' => ['id' => 1]];
    });
    expect($delivery->status)->toBe('success')->and($delivery->response_code)->toBe(200)
        ->and($hook->fresh()->last_status)->toBe('success');
});

it('keeps the secret encrypted in the database', function () {
    $hook = webhook(['user.created']);

    expect(DB::table('webhooks')->value('secret'))->not->toContain('whsec_test')
        ->and($hook->fresh()->secret)->toBe('whsec_test');
});

it('sends each LMS event to the hooks subscribed to it', function () {
    $this->withoutDefer();
    fakeDns();
    Http::fake(['*' => Http::response('', 204)]);
    webhook(Webhook::EVENTS);
    $other = webhook(['quiz.submitted'], ['url' => 'https://other.example.com/hook']);

    $course = Course::factory()->withLessons(1, 1)->create(['enable_certification' => true]);
    $student = User::factory()->create(['email' => 'learner@example.com']);
    app(EnrollmentService::class)->enroll($student, $course);
    app(ProgressService::class)->markComplete($student, $course->orderedLessons()->first());

    $quiz = Quiz::factory()->create(['course_id' => $course->id]);
    QuizSubmitted::dispatch(QuizSubmission::create(['quiz_id' => $quiz->id, 'user_id' => $student->id, 'course_id' => $course->id, 'score' => 3, 'score_out_of' => 4, 'percentage' => 75, 'passed' => true, 'status' => QuizSubmissionStatus::Graded, 'submitted_at' => now()]));

    $assignment = Assignment::create(['title' => 'Ödev', 'question' => 'Yap', 'type' => AssignmentType::Text, 'course_id' => $course->id]);
    AssignmentGraded::dispatch(AssignmentSubmission::create(['assignment_id' => $assignment->id, 'user_id' => $student->id, 'answer' => 'Cevap', 'status' => AssignmentStatus::Pass, 'graded_at' => now()]));

    expect(sentEvents('user.created')[0]['data']['user']['email'])->toBe('learner@example.com')
        ->and(sentEvents('enrollment.created')[0]['data']['enrollment']['course']['id'])->toBe($course->id)
        ->and(sentEvents('lesson.completed')[0]['data']['lesson']['id'])->toBe($course->orderedLessons()->first()->id)
        ->and(sentEvents('course.completed')[0]['data']['enrollment']['progress'])->toEqual(100)
        ->and(sentEvents('certificate.issued')[0]['data']['certificate']['user']['id'])->toBe($student->id)
        ->and(sentEvents('assignment.graded')[0]['data']['submission']['status'])->toBe('pass')
        ->and(sentEvents('quiz.submitted'))->toHaveCount(2)
        ->and(sentEvents('quiz.submitted')[0]['data']['submission']['percentage'])->toEqual(75);

    // The other hook only gets the event it subscribed to.
    expect($other->deliveries()->pluck('event')->all())->toBe(['quiz.submitted'])
        ->and(Certificate::count())->toBe(1);
});

it('sends webhooks only after the response, without delaying API requests', function () {
    fakeDns();
    Http::fake(['*' => Http::response('', 200)]);
    $hook = webhook(['enrollment.created']);
    $course = Course::factory()->create();
    $user = User::factory()->create();

    $this->withToken(apiToken(['write']))->postJson("/api/v1/courses/{$course->id}/enrollments", ['user_id' => $user->id])->assertCreated();

    expect($hook->deliveries()->count())->toBe(1)
        ->and(sentEvents('enrollment.created')[0]['data']['enrollment']['user']['id'])->toBe($user->id);
});

it('ignores inactive hooks', function () {
    $this->withoutDefer();
    fakeDns();
    Http::fake();
    webhook(['user.created'], ['active' => false]);

    User::factory()->create();

    Http::assertNothingSent();
});

it('turns a hook off after 20 failed deliveries in a row', function () {
    fakeDns();
    Http::fake(['*' => Http::response('down', 500)]);
    $hook = webhook(['user.created']);
    $dispatcher = app(WebhookDispatcher::class);

    for ($i = 0; $i < 19; $i++) {
        $dispatcher->deliver($hook, 'user.created', []);
    }
    expect($hook->fresh()->active)->toBeTrue()->and($hook->fresh()->failure_count)->toBe(19);

    $dispatcher->deliver($hook, 'user.created', []);
    $hook->refresh();
    expect($hook->active)->toBeFalse()
        ->and($hook->auto_disabled_at)->not->toBeNull()
        ->and($hook->last_response_code)->toBe(500)
        ->and($hook->deliveries()->first()->response)->toBe('down');

    // Shown in the panel, and switching it back on starts counting afresh.
    $admin = userWithRole('admin');
    $this->actingAs($admin)->get(route('studio.integrations.index'))->assertSee(__('Turned off after :count failures', ['count' => 20]));
    $this->put(route('studio.integrations.webhooks.update', $hook), ['url' => $hook->url, 'events' => ['user.created'], 'active' => 1])->assertSessionHasNoErrors();
    expect($hook->fresh()->active)->toBeTrue()->and($hook->fresh()->failure_count)->toBe(0)->and($hook->fresh()->auto_disabled_at)->toBeNull();
});

it('resets the failure count after a success and keeps the last 100 deliveries', function () {
    fakeDns();
    Http::fakeSequence()->push('', 500)->push('', 500)->whenEmpty(Http::response('', 200));
    $hook = webhook(['user.created']);
    $dispatcher = app(WebhookDispatcher::class);

    $dispatcher->deliver($hook, 'user.created', []);
    $dispatcher->deliver($hook, 'user.created', []);
    expect($hook->fresh()->failure_count)->toBe(2);
    $dispatcher->deliver($hook, 'user.created', []);
    expect($hook->fresh()->failure_count)->toBe(0);

    for ($i = 0; $i < 100; $i++) {
        $dispatcher->deliver($hook, 'user.created', []);
    }
    expect(WebhookDelivery::where('webhook_id', $hook->id)->count())->toBe(100)
        ->and(WebhookDelivery::where('webhook_id', $hook->id)->where('status', 'failed')->exists())->toBeFalse();
});

it('refuses webhook addresses on private networks when saving', function (string $url, array $ips) {
    fakeDns($ips);
    $this->actingAs(userWithRole('admin'))
        ->post(route('studio.integrations.webhooks.store'), ['url' => $url, 'events' => ['user.created'], 'active' => 1])
        ->assertSessionHasErrors('url');

    expect(Webhook::count())->toBe(0);
})->with([
    'loopback' => ['http://127.0.0.1/hook', ['127.0.0.1']],
    'localhost' => ['http://localhost:8000/hook', ['127.0.0.1']],
    'private' => ['https://intranet.example.com/hook', ['10.0.0.5']],
    'one private address among public ones' => ['https://mixed.example.com/hook', ['93.184.216.34', '192.168.1.10']],
    'link-local metadata' => ['http://169.254.169.254/latest/meta-data', ['169.254.169.254']],
    'ipv6 loopback' => ['http://[::1]/hook', ['::1']],
    'ipv4-mapped ipv6' => ['http://[::ffff:127.0.0.1]/hook', ['::ffff:127.0.0.1']],
    'not http' => ['ftp://files.example.com/hook', ['93.184.216.34']],
    'unresolvable' => ['https://nowhere.invalid/hook', []],
]);

it('checks the address again when sending', function () {
    fakeDns(['10.0.0.5']);
    Http::fake();
    $hook = webhook(['user.created']);

    $delivery = app(WebhookDispatcher::class)->deliver($hook, 'user.created', []);

    Http::assertNothingSent();
    expect($delivery->status)->toBe('failed')
        ->and($delivery->response)->toBe(__('Addresses on a private or local network are not allowed.'))
        ->and($hook->fresh()->failure_count)->toBe(1);
});

it('rejects private addresses in the URL guard', function () {
    $guard = new UrlGuard;

    expect(fn () => $guard->resolve('http://127.0.0.1/'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $guard->resolve('http://[fd00::1]/'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $guard->resolve('http://224.0.0.1/'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $guard->resolve('https://user:pass@93.184.216.34/'))->toThrow(InvalidArgumentException::class)
        ->and($guard->resolve('https://93.184.216.34/hook'))->toBe('93.184.216.34');
});

/* ------------------------------------------------------------------- admin UI */

it('keeps the API & webhooks pages for admins only', function (string $role) {
    $hook = webhook(['user.created']);
    $this->actingAs(userWithRole($role));

    $this->get(route('studio.integrations.index'))->assertForbidden();
    $this->get(route('studio.integrations.docs'))->assertForbidden();
    $this->post(route('studio.integrations.tokens.store'), ['name' => 'X', 'abilities' => ['read']])->assertForbidden();
    $this->get(route('studio.integrations.webhooks.edit', $hook))->assertForbidden();
    $this->post(route('studio.integrations.webhooks.test', $hook))->assertForbidden();
    expect(ApiToken::count())->toBe(0);
})->with(['moderator', 'instructor', 'evaluator']);

it('sends guests to the login page', function () {
    $this->get(route('studio.integrations.index'))->assertRedirect(route('login'));
});

it('lets admins create a token that is shown once, and revoke it', function () {
    $admin = userWithRole('admin');

    $this->actingAs($admin)->post(route('studio.integrations.tokens.store'), ['name' => 'HR system', 'abilities' => ['read', 'write'], 'expires_at' => now()->addMonth()->toDateString()])
        ->assertRedirect(route('studio.integrations.index'));
    $token = ApiToken::firstOrFail();
    $plain = session('new_token')['token'];
    expect($token->token_hash)->toBe(hash('sha256', $plain))->and($token->abilities)->toBe(['read', 'write'])
        ->and($token->created_by)->toBe($admin->id)->and($token->expires_at->isFuture())->toBeTrue();

    $this->get(route('studio.integrations.index'))->assertOk()->assertSee($plain)->assertSee('HR system');
    $this->get(route('studio.integrations.index'))->assertOk()->assertDontSee($plain);

    $this->post(route('studio.integrations.tokens.store'), ['name' => 'Bad', 'abilities' => ['admin']])->assertSessionHasErrors('abilities.0');
    $this->post(route('studio.integrations.tokens.store'), ['name' => 'Old', 'abilities' => ['read'], 'expires_at' => now()->subDay()->toDateString()])->assertSessionHasErrors('expires_at');

    $this->delete(route('studio.integrations.tokens.revoke', $token))->assertRedirect();
    expect($token->fresh()->isRevoked())->toBeTrue();
    $this->withToken($plain)->getJson('/api/v1/users')->assertStatus(401);
});

it('lets admins add, test, edit and delete webhooks', function () {
    fakeDns();
    Http::fake(['*' => Http::response('pong', 200)]);
    $this->actingAs(userWithRole('admin'));

    $this->get(route('studio.integrations.webhooks.create'))->assertOk();
    $this->post(route('studio.integrations.webhooks.store'), ['url' => 'https://hooks.example.com/lms', 'events' => ['user.created', 'course.completed'], 'active' => 1])
        ->assertSessionHasNoErrors();
    $hook = Webhook::firstOrFail();
    expect($hook->secret)->toStartWith('whsec_')->and($hook->events)->toBe(['user.created', 'course.completed']);
    $this->get(route('studio.integrations.webhooks.edit', $hook))->assertOk()->assertSee($hook->secret);

    $this->post(route('studio.integrations.webhooks.test', $hook))->assertSessionHas('success', __('Test delivery sent. The endpoint answered :code.', ['code' => 200]));
    Http::assertSent(fn (HttpRequest $request) => $request->header('X-LMS-Event')[0] === 'webhook.test');
    $this->get(route('studio.integrations.webhooks.edit', $hook))->assertSee('webhook.test')->assertSee('pong');

    $secret = $hook->secret;
    $this->put(route('studio.integrations.webhooks.update', $hook), ['url' => 'https://hooks.example.com/v2', 'events' => ['user.created'], 'active' => 0, 'rotate_secret' => 1])
        ->assertSessionHasNoErrors();
    $hook->refresh();
    expect($hook->url)->toBe('https://hooks.example.com/v2')->and($hook->active)->toBeFalse()->and($hook->secret)->not->toBe($secret);

    $this->put(route('studio.integrations.webhooks.update', $hook), ['url' => 'https://hooks.example.com/v2', 'events' => ['nope'], 'active' => 1])->assertSessionHasErrors('events.0');

    $this->delete(route('studio.integrations.webhooks.destroy', $hook))->assertRedirect(route('studio.integrations.index'));
    expect(Webhook::count())->toBe(0)->and(WebhookDelivery::count())->toBe(0);
});

it('shows the API reference to admins', function () {
    $this->actingAs(userWithRole('admin'))->get(route('studio.integrations.docs'))->assertOk()
        ->assertSee(url('/api/v1'))
        ->assertSee('/courses/{id}/enrollments', false)
        ->assertSee('X-LMS-Signature')
        ->assertSee('certificate.issued');
});
