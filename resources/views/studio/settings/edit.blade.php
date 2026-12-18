<x-layouts.app :title="__('Settings')" width="max-w-3xl">
    <x-ui.page-header :title="__('Settings')" :description="__('Site-wide configuration.')" />
    <form data-unsaved method="POST" action="{{ route('studio.settings.update') }}" enctype="multipart/form-data" class="mt-6 flex flex-col gap-5">
        @csrf @method('PUT')
        <x-ui.card :title="__('Branding')">
            <div class="flex flex-col gap-4">
                <x-ui.input name="site_name" :label="__('Site name')" :value="$values['site_name']" required />
                <x-ui.input name="site_tagline" :label="__('Tagline')" :value="$values['site_tagline']" />
                <x-ui.input name="site_url" type="url" :label="__('Site address')" :value="$values['site_url']" placeholder="https://lms.example.com" :hint="__('Used for links in emails. Detected automatically on the first visit.')" />
                <x-ui.input name="contact_email" type="email" :label="__('Contact email')" :value="$values['contact_email']" />
            </div>
        </x-ui.card>
        @php
            $brandColor = old('brand_color', \App\Support\Brand::color());
            $presetPalettes = collect(\App\Support\Brand::PRESETS)->mapWithKeys(fn ($label, $hex) => [$hex => \App\Support\Brand::palette($hex)]);
            $fileInput = 'block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary';
        @endphp
        <x-ui.card :title="__('Appearance')" :description="__('Logo and main colour used across the site, in emails and on certificates.')">
            <div class="flex flex-col gap-5"
                x-data="{
                    color: @js($brandColor),
                    presets: @js($presetPalettes),
                    pick(c) { this.color = c.toLowerCase(); this.preview(); },
                    preview() {
                        const c = this.color, root = document.documentElement.style, exact = this.presets[c];
                        const mix = (p, w) => `color-mix(in oklab, ${c} ${p}%, ${w})`;
                        const ramp = exact || { 50: mix(8, 'white'), 100: mix(15, 'white'), 200: mix(28, 'white'), 300: mix(48, 'white'), 400: mix(70, 'white'), 500: mix(86, 'white'), 600: c, 700: mix(86, 'black'), 800: mix(70, 'black'), 900: mix(56, 'black'), 950: mix(38, 'black') };
                        for (const [stop, value] of Object.entries(ramp)) root.setProperty('--color-accent-' + stop, value);
                    },
                }">
                <input type="hidden" name="brand_color" :value="color">
                <div class="flex flex-col gap-2">
                    <span class="text-body-medium text-text-primary">{{ __('Main colour') }}</span>
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('Main colour') }}">
                        @foreach (\App\Support\Brand::PRESETS as $hex => $name)
                            <button type="button" role="radio" :aria-checked="(color === '{{ $hex }}').toString()" title="{{ $name }}" @click="pick('{{ $hex }}')"
                                class="flex size-8 items-center justify-center rounded-full ring-2 ring-offset-2 ring-offset-background-primary-default transition-shadow duration-150"
                                :class="color === '{{ $hex }}' ? 'ring-text-primary' : 'ring-transparent hover:ring-border-button-hover'"
                                style="background-color: {{ $hex }}">
                                <i class="ri-check-line text-[16px] text-white" x-show="color === '{{ $hex }}'" aria-hidden="true"></i>
                                <span class="sr-only">{{ $name }}</span>
                            </button>
                        @endforeach
                        <label class="relative flex size-8 cursor-pointer items-center justify-center rounded-full ring-2 ring-offset-2 ring-offset-background-primary-default"
                            :class="presets[color] ? 'ring-transparent hover:ring-border-button-hover' : 'ring-text-primary'"
                            style="background: conic-gradient(#ef4444, #f59e0b, #22c55e, #06b6d4, #3b82f6, #a855f7, #ef4444)" title="{{ __('Custom colour') }}">
                            <input type="color" class="absolute inset-0 size-full cursor-pointer opacity-0" :value="color" @input="pick($event.target.value)" aria-label="{{ __('Custom colour') }}">
                            <i class="ri-palette-line text-[16px] text-white drop-shadow" aria-hidden="true"></i>
                        </label>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-caption-1-regular text-text-tertiary">{{ __('Selected') }}:</span>
                        <code class="rounded bg-background-tertiary-default px-1.5 py-0.5 text-caption-1-medium text-text-secondary" x-text="color.toUpperCase()"></code>
                        <button type="button" class="text-caption-1-medium text-accent-600 hover:underline" x-show="color !== '{{ \App\Support\Brand::DEFAULT }}'" @click="pick('{{ \App\Support\Brand::DEFAULT }}')">{{ __('Reset to default') }}</button>
                    </div>
                    @error('brand_color')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                    <x-ui.hint>{{ __('The page previews the colour right away; save to apply it for everyone. Very light colours are darkened a little so white text on buttons stays readable.') }}</x-ui.hint>
                </div>

                <div class="flex flex-wrap items-center gap-3 rounded-2lg bg-background-secondary-default p-3">
                    <x-ui.button size="small" icon="ri-play-circle-line" type="button">{{ __('Primary button') }}</x-ui.button>
                    <a href="#" @click.prevent class="text-body-medium text-accent-600 hover:underline">{{ __('Link') }}</a>
                    <span class="rounded-full bg-accent-100 px-2 py-0.5 text-caption-1-medium text-accent-700 dark:bg-accent-950 dark:text-accent-300">{{ __('Badge') }}</span>
                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-background-tertiary-default"><div class="h-full w-2/3 rounded-full bg-accent-500"></div></div>
                </div>

                <x-ui.divider />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field :label="__('Logo')" name="logo" :hint="__('PNG, JPG or WebP, up to 2 MB. A wide logo about 28 px high looks best.')">
                        @if ($values['logo'])
                            <div class="mb-2 flex items-center gap-3 rounded-lg bg-background-secondary-default p-2"><img src="{{ Storage::disk('public')->url($values['logo']) }}" alt="" class="h-8 w-auto max-w-40 object-contain"></div>
                            <x-ui.checkbox name="remove_logo" :label="__('Remove logo')" />
                        @endif
                        <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif" class="mt-1 {{ $fileInput }}">
                    </x-ui.field>
                    <x-ui.field :label="__('Logo for dark mode')" name="logo_dark" :hint="__('Optional. A light-coloured version shown when the dark theme is on; without one, the logo above is used.')">
                        @if ($values['logo_dark'])
                            <div class="mb-2 flex items-center gap-3 rounded-lg bg-[#181818] p-2"><img src="{{ Storage::disk('public')->url($values['logo_dark']) }}" alt="" class="h-8 w-auto max-w-40 object-contain"></div>
                            <x-ui.checkbox name="remove_logo_dark" :label="__('Remove dark mode logo')" />
                        @endif
                        <input type="file" name="logo_dark" accept="image/png,image/jpeg,image/webp,image/gif" class="mt-1 {{ $fileInput }}">
                    </x-ui.field>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field :label="__('Browser icon (favicon)')" name="favicon" :hint="__('Square PNG or ICO, up to 512 KB. Without one, the logo is used.')">
                        @if ($values['favicon'])
                            <div class="mb-2 flex items-center gap-3 rounded-lg bg-background-secondary-default p-2"><img src="{{ Storage::disk('public')->url($values['favicon']) }}" alt="" class="size-8 object-contain"></div>
                            <x-ui.checkbox name="remove_favicon" :label="__('Remove icon')" />
                        @endif
                        <input type="file" name="favicon" accept="image/png,image/x-icon,image/vnd.microsoft.icon,image/jpeg,image/webp" class="mt-1 {{ $fileInput }}">
                    </x-ui.field>
                </div>
                <x-ui.switch name="logo_show_name" :checked="$values['logo_show_name']" :label="__('Show the site name next to the logo')" :description="__('Turn off if your logo already contains the name.')" />
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Access')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="allow_signup" :checked="$values['allow_signup']" :label="__('Allow sign up')" :description="__('Anyone can create an account.')" />
                <x-ui.switch name="require_email_verification" :checked="$values['require_email_verification']" :label="__('Require email verification')"
                    :description="__('New learners confirm their address with a link before they can enroll. Existing accounts and accounts created by admins are already verified.')" />
                @if ($values['require_email_verification'] && ! \App\Support\MailSettings::configured())
                    <x-ui.notification type="info">{!! __('Verification starts once email sending is set up under :link. Until then nobody is asked to verify.', ['link' => '<a href="'.route('studio.emails.index').'" class="underline">'.e(__('Emails')).'</a>']) !!}</x-ui.notification>
                @endif
                <x-ui.switch name="allow_guest_access" :checked="$values['allow_guest_access']" :label="__('Guest access to previews')" :description="__('Visitors can open free preview lessons without logging in.')" />
                <x-ui.select name="default_locale" :label="__('Default language')" :options="['tr' => 'Türkçe', 'en' => 'English']" :value="$values['default_locale']" />
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Sidebar')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="show_batches" :checked="$values['show_batches']" :label="__('Batches')" />
                <x-ui.switch name="show_programs" :checked="$values['show_programs']" :label="__('Programs')" />
                <x-ui.switch name="show_certificates" :checked="$values['show_certificates']" :label="__('Certificates')" />
                <x-ui.switch name="show_blog" :checked="$values['show_blog']" :label="__('Blog')" />
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Accessibility')">
            <x-ui.switch name="accessibility_widget" :checked="$values['accessibility_widget']" :label="__('Accessibility tool')"
                :description="__('Shows a button in the bottom corner of every page. Visitors can enlarge text, raise contrast, underline links, add text spacing, stop animations, highlight focus and enlarge the cursor. Their choices are remembered on their device.')" />
        </x-ui.card>
        <x-ui.card :title="__('Points')" :description="__('Learners earn points for their progress and compete on leaderboards. Each action pays once.')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="points_enabled" :checked="$values['points_enabled']" :label="__('Enable points and leaderboard')"
                    :description="__('When off, points are not awarded and the leaderboard is hidden.')" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input type="number" min="0" max="10000" name="points_lesson_completed" :label="__('Lesson completed')" :value="$values['points_lesson_completed']" required />
                    <x-ui.input type="number" min="0" max="10000" name="points_quiz_passed" :label="__('Quiz passed')" :value="$values['points_quiz_passed']" required />
                    <x-ui.input type="number" min="0" max="10000" name="points_quiz_high_score" :label="__('Quiz score of 90% or more (bonus)')" :value="$values['points_quiz_high_score']" required />
                    <x-ui.input type="number" min="0" max="10000" name="points_assignment_passed" :label="__('Assignment passed')" :value="$values['points_assignment_passed']" required />
                    <x-ui.input type="number" min="0" max="10000" name="points_course_completed" :label="__('Course completed')" :value="$values['points_course_completed']" required />
                </div>
                <x-ui.hint>{{ __('New values apply to points earned from now on.') }}</x-ui.hint>
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Certificates')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="certificate_signatory" :label="__('Signatory name')" :value="$values['certificate_signatory']" />
                <x-ui.input name="certificate_signatory_title" :label="__('Signatory title')" :value="$values['certificate_signatory_title']" />
            </div>
        </x-ui.card>
        <x-ui.form-actions><x-ui.button icon="ri-save-line">{{ __('Save settings') }}</x-ui.button></x-ui.form-actions>
    </form>
</x-layouts.app>
