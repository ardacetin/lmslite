{{-- Visitor footer. Only links that lead somewhere real. --}}
@php $footerPages = \App\Models\Page::inMenu('footer'); @endphp
<footer class="mt-24 border-t border-separator-border bg-background-secondary-default">
    <div @class(['mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 lg:px-8', 'lg:grid-cols-4' => $footerPages->isEmpty(), 'lg:grid-cols-5' => $footerPages->isNotEmpty()])>
        <div class="lg:col-span-2">
            @include('partials.logo')
            <p class="mt-3 max-w-sm text-body-regular text-pretty text-text-secondary">{{ __($lmsSettings['site_tagline']) }}</p>
            @if ($lmsSettings['newsletter_enabled'])
                <form method="POST" action="{{ route('newsletter.subscribe') }}" class="mt-5 max-w-sm" id="newsletter">
                    @csrf
                    <label for="newsletter_email" class="text-body-medium text-text-primary">{{ __('Get an email when a new course opens') }}</label>
                    <div class="mt-2 flex gap-2">
                        <input type="email" name="email" id="newsletter_email" required maxlength="191" autocomplete="email" placeholder="{{ __('Your email address') }}"
                            class="h-10 min-w-0 flex-1 rounded-2lg bg-background-tertiary-default px-3 text-body-regular text-text-primary ring-2 ring-inset ring-transparent outline-none placeholder:text-text-tertiary hover:ring-border-button-hover focus:ring-border-button-active">
                        <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                        <x-ui.button icon="ri-mail-add-line">{{ __('Subscribe') }}</x-ui.button>
                    </div>
                    @error('email', 'newsletter')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                    <p class="mt-2 text-caption-1-regular text-text-tertiary">{{ __('No spam. Unsubscribe with one click.') }}</p>
                </form>
            @endif
            @if ($lmsSettings['contact_email'])
                <a href="mailto:{{ $lmsSettings['contact_email'] }}" class="mt-4 inline-flex items-center gap-1.5 text-body-medium text-text-secondary hover:text-text-primary">
                    <i class="ri-mail-line text-[16px]"></i>{{ $lmsSettings['contact_email'] }}
                </a>
            @endif
        </div>
        <div>
            <h2 class="text-caption-1-semibold uppercase tracking-wide text-text-tertiary">{{ __('Explore') }}</h2>
            <ul class="mt-3 flex flex-col gap-2 text-body-regular">
                <li><a href="{{ route('courses.index') }}" class="text-text-secondary hover:text-text-primary">{{ __('Courses') }}</a></li>
                @if ($lmsSettings['show_batches'])<li><a href="{{ route('batches.index') }}" class="text-text-secondary hover:text-text-primary">{{ __('Batches') }}</a></li>@endif
                @if ($lmsSettings['show_programs'])<li><a href="{{ route('programs.index') }}" class="text-text-secondary hover:text-text-primary">{{ __('Programs') }}</a></li>@endif
                @if ($lmsSettings['show_blog'])<li><a href="{{ route('blog.index') }}" class="text-text-secondary hover:text-text-primary">{{ __('Blog') }}</a></li>@endif
            </ul>
        </div>
        @if ($footerPages->isNotEmpty())
            <div>
                <h2 class="text-caption-1-semibold uppercase tracking-wide text-text-tertiary">{{ __('Information') }}</h2>
                <ul class="mt-3 flex flex-col gap-2 text-body-regular">
                    @foreach ($footerPages as $menuPage)
                        <li><a href="{{ $menuPage->url() }}" @if($menuPage->isCurrent()) aria-current="page" @endif class="text-text-secondary hover:text-text-primary aria-[current=page]:text-text-primary">{{ $menuPage->menuTitle() }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div>
            <h2 class="text-caption-1-semibold uppercase tracking-wide text-text-tertiary">{{ __('Account') }}</h2>
            <ul class="mt-3 flex flex-col gap-2 text-body-regular">
                <li><a href="{{ route('login') }}" class="text-text-secondary hover:text-text-primary">{{ __('Log in') }}</a></li>
                @if ($lmsSettings['allow_signup'] && Route::has('register'))
                    <li><a href="{{ route('register') }}" class="text-text-secondary hover:text-text-primary">{{ __('Sign up') }}</a></li>
                @endif
                @if (Route::has('password.request'))
                    <li><a href="{{ route('password.request') }}" class="text-text-secondary hover:text-text-primary">{{ __('Forgot password?') }}</a></li>
                @endif
            </ul>
        </div>
    </div>
    <div class="border-t border-separator-border">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-5 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <p class="text-caption-1-regular text-text-tertiary">© {{ now()->year }} {{ $lmsSettings['site_name'] }}. {{ __('All rights reserved.') }}</p>
            @if ($legal = \App\Support\LegalPages::links())
                <ul class="flex flex-wrap gap-x-5 gap-y-2 text-caption-1-medium">
                    @foreach ($legal as $legalKey => $link)
                        <li><a href="{{ $link['url'] }}" @if(request()->routeIs('legal.show') && request()->route('page') === $legalKey) aria-current="page" @endif class="text-text-secondary hover:text-text-primary aria-[current=page]:text-text-primary">{{ $link['title'] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</footer>
