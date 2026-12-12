<?php

use App\Mail\TemplateMail;
use App\Models\EmailLog;
use App\Models\User;
use App\Services\LifecycleMailer;
use App\Services\UserImport;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

beforeEach(function () {
    Mail::fake();
    app(Settings::class)->set(['mail_enabled' => true, 'site_name' => 'TAPV Akademi']);
    $this->admin = userWithRole('admin');
});

it('reads pasted rows in any column order and skips headers', function () {
    $rows = app(UserImport::class)->check(app(UserImport::class)->rowsFromText(
        "Ad Soyad\tE-posta\nAyşe Yılmaz\tayse@example.com\nmehmet@example.com; Mehmet Demir\nZeynep, Kaya, ZEYNEP@example.com\nAli Veli ali@example.com\n\nAdsız\tnot-an-email"
    ));

    expect(array_column($rows, 'email'))->toBe(['ayse@example.com', 'mehmet@example.com', 'zeynep@example.com', 'ali@example.com', ''])
        ->and(array_column($rows, 'name'))->toBe(['Ayşe Yılmaz', 'Mehmet Demir', 'Zeynep Kaya', 'Ali Veli', 'Adsız not-an-email'])
        ->and(array_column($rows, 'status'))->toBe(['new', 'new', 'new', 'new', 'invalid']);
});

it('marks registered, duplicate and nameless rows', function () {
    User::factory()->create(['email' => 'var@example.com']);

    $rows = app(UserImport::class)->check(app(UserImport::class)->rowsFromText("Var Olan\tvar@example.com\nYeni\tyeni@example.com\nYeni Tekrar\tYENI@example.com\n\tadsiz@example.com"));

    expect(array_column($rows, 'status'))->toBe(['exists', 'new', 'duplicate', 'invalid']);
});

it('previews a pasted list and adds the new users with a welcome email', function () {
    User::factory()->create(['email' => 'var@example.com']);

    $this->actingAs($this->admin)
        ->post(route('studio.users.import.preview'), ['source' => 'paste', 'text' => "Ayşe Yılmaz\tayse@example.com\nVar Olan\tvar@example.com"])
        ->assertOk()->assertSee('ayse@example.com')->assertSee(__('Already registered'))
        ->assertSee('name="users[0][email]" value="ayse@example.com"', false)
        ->assertDontSee('name="users[1][email]"', false);

    $this->post(route('studio.users.import.store'), ['users' => [['name' => 'Ayşe Yılmaz', 'email' => 'ayse@example.com']], 'send_welcome' => 1])
        ->assertRedirect(route('studio.users.index'))->assertSessionHas('success');

    $user = User::where('email', 'ayse@example.com')->firstOrFail();
    expect($user->hasRole('student'))->toBeTrue()->and($user->email_verified_at)->not->toBeNull();

    Mail::assertSent(TemplateMail::class, function (TemplateMail $mail) use ($user) {
        $html = $mail->render();

        return $mail->hasTo('ayse@example.com')
            && str_contains($mail->subjectLine, 'TAPV Akademi')
            && str_contains($html, 'Şifrenizi oluşturun')
            && str_contains($html, '/invitation/'.$user->username.'/')
            && str_contains($html, 'display:inline-block;padding:11px 22px');
    });
    expect(EmailLog::where('template', 'invitation')->where('status', 'sent')->count())->toBe(1);
});

it('adds users without email when the admin says no', function () {
    $this->actingAs($this->admin)
        ->post(route('studio.users.import.store'), ['users' => [['name' => 'Sessiz', 'email' => 'sessiz@example.com']], 'send_welcome' => 0])
        ->assertRedirect();

    expect(User::where('email', 'sessiz@example.com')->exists())->toBeTrue();
    Mail::assertNothingSent();
});

it('imports an Excel file made from the template', function () {
    $this->actingAs($this->admin)->get(route('studio.users.import.template'))->assertOk()
        ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
    $writer = new Writer;
    $writer->openToFile($path);
    $writer->addRow(Row::fromValues(['Ad Soyad', 'E-posta']));
    $writer->addRow(Row::fromValues(['Can Öztürk', 'can@example.com']));
    $writer->addRow(Row::fromValues(['Elif Şahin', 'elif@example.com']));
    $writer->close();

    $this->post(route('studio.users.import.preview'), ['source' => 'file', 'file' => new UploadedFile($path, 'liste.xlsx', null, null, true)])
        ->assertOk()->assertSee('can@example.com')->assertSee('elif@example.com')->assertSee('Elif Şahin');
});

it('rejects an empty list and keeps the page for non-admins closed', function () {
    $this->actingAs($this->admin)->from(route('studio.users.import'))
        ->post(route('studio.users.import.preview'), ['source' => 'paste', 'text' => "Ad Soyad\tE-posta"])
        ->assertSessionHasErrors('text');

    $this->actingAs(userWithRole('instructor'))->get(route('studio.users.import'))->assertForbidden();
    $this->actingAs(userWithRole('instructor'))->post(route('studio.users.import.store'), ['users' => [['name' => 'X', 'email' => 'x@example.com']], 'send_welcome' => 0])->assertForbidden();
});

it('lets an invited user create a password once', function () {
    $user = User::factory()->create(['email' => 'davet@example.com']);
    $url = app(LifecycleMailer::class)->invitationUrl($user);

    $this->get($url)->assertOk()->assertSee(__('Create your password'))->assertSee('davet@example.com');

    $this->post($url, ['password' => 'Yeni-Sifre-2026', 'password_confirmation' => 'Yeni-Sifre-2026'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
    expect(Hash::check('Yeni-Sifre-2026', $user->fresh()->password))->toBeTrue();

    // The same link cannot be used again, and a tampered link never works.
    auth()->logout();
    $this->get($url)->assertForbidden()->assertSee(__('This link is no longer valid'));
    $this->get(str_replace('signature=', 'signature=x', $url))->assertForbidden();
});

it('lets admins edit the welcome email for added users', function () {
    $this->actingAs($this->admin)->get(route('studio.emails.edit', 'invitation'))->assertOk()->assertSee('set_password_url');
    $this->put(route('studio.emails.update', 'invitation'), ['subject' => 'Merhaba {{name}}', 'body' => "Hoş geldin\n\n[Şifre belirle]({{set_password_url}})"])->assertSessionHasNoErrors();

    $user = User::factory()->create();
    app(LifecycleMailer::class)->invitation($user);
    Mail::assertSent(TemplateMail::class, fn (TemplateMail $m) => $m->subjectLine === 'Merhaba '.$user->name && str_contains($m->render(), 'Şifre belirle'));
});
