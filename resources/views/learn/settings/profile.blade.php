<x-layouts.app :title="__('Account Settings')" width="max-w-3xl">
    <x-ui.page-header :title="__('Account Settings')" />
    <div class="mt-6 flex flex-col gap-5">
        <x-ui.card :title="__('Profile')" :description="__('This information appears on your public profile.')">
            <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data" class="flex flex-col gap-4">
                @csrf @method('PUT')
                <div class="flex items-center gap-4">
                    <x-ui.avatar :user="$user" size="xl" />
                    <div class="flex flex-col gap-2">
                        <input type="file" name="avatar" accept="image/*" class="text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                        @if ($user->avatar)<x-ui.checkbox name="remove_avatar" :label="__('Remove photo')" />@endif
                        @error('avatar')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="name" :label="__('Full name')" :value="$user->name" required />
                    <x-ui.input name="username" :label="__('Username')" :value="$user->username" required :hint="route('profile.show', $user)" />
                    <x-ui.input name="email" type="email" :label="__('Email')" :value="$user->email" required />
                    <x-ui.select name="locale" :label="__('Language')" :options="['tr' => 'Türkçe', 'en' => 'English']" :value="$user->locale ?? app()->getLocale()" />
                </div>
                <x-ui.input name="headline" :label="__('Headline')" :value="$user->headline" :placeholder="__('e.g. Software developer')" />
                <x-ui.textarea name="bio" :label="__('Bio')" rows="4" :value="$user->bio" />
                @if ($lmsSettings['points_enabled'])
                    <x-ui.switch name="show_on_leaderboard" :checked="$user->show_on_leaderboard" :label="__('Show me on leaderboards')"
                        :description="__('Others see your name, photo and points. You always see your own points.')" />
                @endif
                <div><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></div>
            </form>
        </x-ui.card>

        @if ($lmsSettings['newsletter_enabled'])
            <x-ui.card :title="__('Newsletter')" :description="__('News from :site, such as new courses, sent to :email.', ['site' => $lmsSettings['site_name'], 'email' => $user->email])">
                <form method="POST" action="{{ route('settings.newsletter') }}" class="flex flex-wrap items-center justify-between gap-3">
                    @csrf @method('PUT')
                    <input type="hidden" name="subscribe" value="{{ $newsletterSubscribed ? 0 : 1 }}">
                    <span class="flex items-center gap-2 text-body-medium text-text-primary">
                        <i class="{{ $newsletterSubscribed ? 'ri-checkbox-circle-fill text-status-lime-text' : 'ri-mail-line text-foreground-icon-tertiary' }} text-[18px]" aria-hidden="true"></i>
                        {{ $newsletterSubscribed ? __('You are subscribed to the newsletter.') : __('You are not subscribed to the newsletter.') }}
                    </span>
                    <x-ui.button :variant="$newsletterSubscribed ? 'secondary' : 'primary'" size="small" :icon="$newsletterSubscribed ? 'ri-mail-close-line' : 'ri-mail-add-line'">{{ $newsletterSubscribed ? __('Unsubscribe') : __('Subscribe') }}</x-ui.button>
                </form>
            </x-ui.card>
        @endif

        @if ($signupFields->isNotEmpty())
            <x-ui.card :title="__('Additional information')" :description="__('Answers you gave when signing up. Only administrators can see them.')">
                <form method="POST" action="{{ route('settings.answers.update') }}" class="flex flex-col gap-4">
                    @csrf @method('PUT')
                    @foreach ($signupFields as $field)
                        @include('partials.signup-field', ['field' => $field, 'value' => $signupAnswers[$field->id] ?? null])
                    @endforeach
                    <div><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></div>
                </form>
            </x-ui.card>
        @endif

        <x-ui.card :title="__('Password')">
            <form method="POST" action="{{ route('user-password.update') }}" class="flex flex-col gap-4">
                @csrf @method('PUT')
                <x-ui.input name="current_password" type="password" :label="__('Current password')" autocomplete="current-password" />
                @error('current_password', 'updatePassword')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="password" type="password" :label="__('New password')" autocomplete="new-password" />
                    <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" />
                </div>
                @error('password', 'updatePassword')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                <div><x-ui.button variant="secondary" icon="ri-lock-password-line">{{ __('Update password') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
