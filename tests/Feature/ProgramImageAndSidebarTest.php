<?php

use App\Models\Program;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('lets a moderator add, replace and remove a program featured image', function () {
    Storage::fake('public');
    $admin = userWithRole('admin');

    $this->actingAs($admin)->post(route('studio.programs.store'), [
        'title' => 'Web geliştirme yolu', 'published' => '1', 'image' => UploadedFile::fake()->image('kapak.jpg', 1200, 600),
    ])->assertSessionHasNoErrors();

    $program = Program::where('title', 'Web geliştirme yolu')->firstOrFail();
    $first = $program->image;
    expect($first)->toStartWith('programs/');
    Storage::disk('public')->assertExists($first);

    // Shown on the list card and on the program page.
    $this->get(route('programs.index'))->assertOk()->assertSee($program->image_url, false);
    $this->get(route('programs.show', $program))->assertOk()->assertSee($program->image_url, false);

    // Replacing deletes the old file.
    $this->put(route('studio.programs.update', $program), ['title' => $program->title, 'image' => UploadedFile::fake()->image('yeni.png')])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing($first);
    $second = $program->fresh()->image;
    Storage::disk('public')->assertExists($second);

    // Removing clears it.
    $this->put(route('studio.programs.update', $program), ['title' => $program->title, 'remove_image' => '1'])->assertSessionHasNoErrors();
    expect($program->fresh()->image)->toBeNull();
    Storage::disk('public')->assertMissing($second);
});

it('rejects files that are not images', function () {
    Storage::fake('public');
    $this->actingAs(userWithRole('admin'))->post(route('studio.programs.store'), [
        'title' => 'Program', 'image' => UploadedFile::fake()->create('notlar.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('image');
});

it('groups the studio menu and opens the group of the current page', function () {
    $this->actingAs(userWithRole('admin'))->get(route('studio.legal.index'))->assertOk()
        ->assertSee('data-nav-group="courses"', false)
        ->assertSee('data-nav-group="evaluation"', false)
        ->assertSeeInOrder(['data-nav-group="settings"', 'aria-expanded="true"', route('studio.settings.edit'), route('studio.home.index'), route('studio.emails.index'), route('studio.signup-fields.index'), route('studio.legal.index')], false);
});

it('shows instructors only the groups they can use', function () {
    $this->actingAs(userWithRole('instructor'))->get(route('dashboard'))->assertOk()
        ->assertSee('data-nav-group="courses"', false)
        ->assertDontSee('data-nav-group="settings"', false)
        ->assertDontSee('data-nav-group="evaluation"', false)
        ->assertDontSee(route('studio.programs.index'), false);
});
