<x-layouts.app :title="$user->name" width="max-w-3xl">
    <x-ui.page-header :title="$user->name" :description="$user->email">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Users') => route('studio.users.index'), $user->name => null]" /></x-slot:breadcrumb>
        <x-slot:actions><x-ui.button :href="route('profile.show', $user)" variant="secondary" icon="ri-user-line" target="_blank">{{ __('Profile') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <div class="mt-6 grid grid-cols-2 gap-3">
        <x-ui.stat-card :label="__('Enrollments')" :value="$user->enrollments_count" icon="ri-book-open-line" />
        <x-ui.stat-card :label="__('Certificates')" :value="$user->certificates_count" icon="ri-award-line" />
    </div>
    @if ($answers->isNotEmpty())
        <x-ui.card :title="__('Sign-up answers')" class="mt-5">
            <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                @foreach ($answers as $a)
                    <div class="min-w-0">
                        <dt class="text-caption-1-medium text-text-tertiary">{{ $a['label'] }}@if ($a['hidden']) <span class="text-text-tertiary">({{ __('hidden question') }})</span>@endif</dt>
                        <dd class="mt-0.5 text-body-regular break-words whitespace-pre-line text-text-primary">{{ $a['value'] !== '' ? $a['value'] : '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>
    @endif
    <form data-unsaved method="POST" action="{{ route('studio.users.update', $user) }}" class="mt-5">
        @csrf @method('PUT')
        <x-ui.card :title="__('Roles & access')">
            <div class="flex flex-col gap-4">
                @foreach (\App\Enums\Role::cases() as $role)
                    <x-ui.checkbox name="roles[]" :value="$role->value" :id="'role_'.$role->value" :checked="$user->hasRole($role->value)" :label="$role->label()" :description="match ($role) {
                        \App\Enums\Role::Admin => __('Full access, including users and site settings.'),
                        \App\Enums\Role::Moderator => __('Publish courses, manage batches, programs, badges and categories.'),
                        \App\Enums\Role::Instructor => __('Create courses, quizzes, assignments and batches.'),
                        \App\Enums\Role::Evaluator => __('Run certification evaluations and grade submissions.'),
                        \App\Enums\Role::Student => __('Enroll in courses and batches.'),
                    }" />
                @endforeach
                <x-ui.divider />
                <x-ui.switch name="is_active" :checked="$user->is_active" :label="__('Active')" :description="__('Inactive users cannot log in.')" />
                <x-ui.switch name="email_verified" :checked="$user->email_verified_at !== null" :label="__('Email verified')"
                    :description="$user->email_verified_at ? __('Verified on :date.', ['date' => $user->email_verified_at->translatedFormat('j F Y H:i')]) : __('Turn on to confirm the address by hand, e.g. when the learner cannot receive the email.')" />
            </div>
            <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
