<?php

use App\Enums\SignupFieldType;
use App\Models\SignupAnswer;
use App\Models\SignupField;
use App\Models\User;

function signupPayload(array $extra = []): array
{
    return ['name' => 'Ayşe Demir', 'email' => 'ayse@example.com', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123', 'extra' => $extra];
}

it('lets an admin add, edit, hide and delete sign-up questions', function () {
    $admin = userWithRole('admin');

    $this->actingAs($admin)->get(route('studio.signup-fields.index'))->assertOk()->assertSee(__('No extra questions yet'));

    $this->actingAs($admin)->post(route('studio.signup-fields.store'), [
        'label' => 'Şehir', 'type' => 'select', 'options' => "İstanbul\nAnkara\n\nİzmir\nAnkara", 'required' => '1', 'is_active' => '1',
    ])->assertRedirect(route('studio.signup-fields.index'));

    $field = SignupField::sole();
    expect($field->type)->toBe(SignupFieldType::Select)
        ->and($field->options)->toBe(['İstanbul', 'Ankara', 'İzmir'])
        ->and($field->required)->toBeTrue();

    $this->actingAs($admin)->put(route('studio.signup-fields.update', $field), ['label' => 'Yaşadığınız şehir', 'type' => 'text', 'options' => "a\nb", 'required' => '0', 'is_active' => '1'])->assertRedirect();
    expect($field->fresh())->label->toBe('Yaşadığınız şehir')->options->toBeNull()->required->toBeFalse();

    $this->actingAs($admin)->post(route('studio.signup-fields.toggle', $field));
    expect($field->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->delete(route('studio.signup-fields.destroy', $field))->assertRedirect();
    expect(SignupField::count())->toBe(0);
});

it('needs at least two options for choice questions', function () {
    $this->actingAs(userWithRole('admin'))->post(route('studio.signup-fields.store'), ['label' => 'Seçim', 'type' => 'radio', 'options' => 'Tek'])
        ->assertSessionHasErrors('options');
    expect(SignupField::count())->toBe(0);
});

it('restricts the sign-up form editor to admins', function () {
    $field = SignupField::create(['label' => 'Telefon', 'type' => 'phone']);
    foreach ([userWithRole(), userWithRole('instructor'), userWithRole('moderator')] as $user) {
        $this->actingAs($user)->get(route('studio.signup-fields.index'))->assertForbidden();
        $this->actingAs($user)->post(route('studio.signup-fields.store'), ['label' => 'X', 'type' => 'text'])->assertForbidden();
        $this->actingAs($user)->delete(route('studio.signup-fields.destroy', $field))->assertForbidden();
    }
});

it('reorders questions', function () {
    $a = SignupField::create(['label' => 'A', 'type' => 'text', 'position' => 0]);
    $b = SignupField::create(['label' => 'B', 'type' => 'text', 'position' => 1]);

    $this->actingAs(userWithRole('admin'))->postJson(route('studio.signup-fields.reorder'), ['fields' => [$b->id, $a->id]])->assertOk();

    expect(SignupField::query()->active()->pluck('label')->all())->toBe(['B', 'A']);
});

it('shows active questions on the sign-up form and stores the answers', function () {
    $phone = SignupField::create(['label' => 'Telefon', 'type' => 'phone', 'required' => true]);
    $topics = SignupField::create(['label' => 'İlgi alanları', 'type' => 'checkboxes', 'options' => ['Yazılım', 'Tasarım', 'Veri']]);
    $news = SignupField::create(['label' => 'Yeni eğitimlerden haberdar olmak istiyorum', 'type' => 'consent']);
    SignupField::create(['label' => 'Gizli soru', 'type' => 'text', 'is_active' => false]);

    $this->get(route('register'))->assertOk()->assertSee('Telefon')->assertSee('Tasarım')->assertDontSee('Gizli soru');

    $this->post(route('register'), signupPayload([$phone->id => '+90 532 111 22 33', $topics->id => ['Veri', 'Yazılım'], $news->id => '0']))
        ->assertRedirect('/dashboard');

    $user = User::where('email', 'ayse@example.com')->sole();
    $answers = $user->signupAnswers->pluck('value', 'signup_field_id');
    expect($answers[$phone->id])->toBe('+90 532 111 22 33')
        ->and(json_decode($answers[$topics->id], true))->toBe(['Yazılım', 'Veri'])
        ->and($answers->has($news->id))->toBeFalse();
});

it('validates required and invalid answers on sign up', function () {
    $phone = SignupField::create(['label' => 'Telefon', 'type' => 'phone', 'required' => true]);
    $city = SignupField::create(['label' => 'Şehir', 'type' => 'select', 'options' => ['İstanbul', 'Ankara']]);
    $kvkk = SignupField::create(['label' => 'Aydınlatma metnini okudum', 'type' => 'consent', 'required' => true]);

    $this->post(route('register'), signupPayload([$phone->id => 'abc', $city->id => 'Paris', $kvkk->id => '0']))
        ->assertSessionHasErrors(["extra.{$phone->id}", "extra.{$city->id}", "extra.{$kvkk->id}"]);

    $this->post(route('register'), signupPayload([$city->id => 'Ankara']))->assertSessionHasErrors("extra.{$phone->id}");

    expect(User::where('email', 'ayse@example.com')->exists())->toBeFalse();
});

it('lets learners update their answers and shows them to admins and in the export', function () {
    $job = SignupField::create(['label' => 'Meslek', 'type' => 'text']);
    $user = userWithRole();

    $this->actingAs($user)->get(route('settings.profile'))->assertOk()->assertSee('Meslek');
    $this->actingAs($user)->put(route('settings.answers.update'), ['extra' => [$job->id => 'Öğretmen']])->assertRedirect();
    expect(SignupAnswer::where('user_id', $user->id)->value('value'))->toBe('Öğretmen');

    $admin = userWithRole('admin');
    $this->actingAs($admin)->get(route('studio.users.edit', $user))->assertOk()->assertSee('Meslek')->assertSee('Öğretmen');

    // Hidden questions still show the answers already given.
    $job->update(['is_active' => false]);
    $this->actingAs($admin)->get(route('studio.users.edit', $user))->assertSee('Öğretmen');

    $response = $this->actingAs($admin)->get(route('studio.users.export'))->assertOk();
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $response->streamedContent());
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = $zip->getFromName('xl/worksheets/sheet1.xml').$zip->getFromName('xl/sharedStrings.xml');
    expect($xml)->toContain('Meslek')->toContain('Öğretmen');
    @unlink($path);

    // Emptying an answer removes it.
    $job->update(['is_active' => true]);
    $this->actingAs($user)->put(route('settings.answers.update'), ['extra' => [$job->id => '']]);
    expect(SignupAnswer::where('user_id', $user->id)->exists())->toBeFalse();
});

it('deletes the answers together with the question', function () {
    $field = SignupField::create(['label' => 'Şehir', 'type' => 'text']);
    SignupAnswer::create(['user_id' => userWithRole()->id, 'signup_field_id' => $field->id, 'value' => 'İzmir']);

    $this->actingAs(userWithRole('admin'))->delete(route('studio.signup-fields.destroy', $field));

    expect(SignupAnswer::count())->toBe(0);
});
