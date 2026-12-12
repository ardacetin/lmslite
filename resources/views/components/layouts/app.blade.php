@props(['title' => null, 'width' => 'max-w-6xl', 'hideErrors' => false, 'description' => null, 'ogImage' => null, 'ogType' => 'website', 'noindex' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen font-sans">
<a href="#main" class="sr-only z-[60] rounded-lg bg-background-full px-3 py-2 text-body-medium text-text-primary shadow-card focus:not-sr-only focus:fixed focus:start-3 focus:top-3">{{ __('Skip to content') }}</a>
@guest
{{-- Visitors: a landing-style shell with a floating top bar and a footer, no portal sidebar. --}}
<div class="flex min-h-screen flex-col">
    @include('partials.public-nav')
    <main id="main" class="mx-auto w-full {{ $width === 'max-w-6xl' ? 'max-w-7xl' : $width }} flex-1 px-4 pt-24 pb-4 lg:px-8">
        @if ($errors->any() && ! $hideErrors)
            <x-ui.notification type="error" class="mb-4" data-form-errors>{{ __('Please check the form for errors.') }}</x-ui.notification>
        @endif
        {{ $slot }}
    </main>
    @include('partials.public-footer')
</div>
@else
{{-- Signed-in users: the portal with its sidebar. --}}
<div x-data="{ sidebar: false }" class="flex min-h-screen">
    {{-- Desktop sidebar --}}
    <aside class="sticky top-0 hidden h-screen shrink-0 p-3 lg:block">
        <div class="h-full w-[260px] rounded-3xl border border-border-button-white bg-background-secondary-default p-3 shadow-sidebar">
            @include('partials.sidebar')
        </div>
    </aside>

    {{-- Mobile sidebar (drawer) --}}
    <div x-show="sidebar" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true">
        <div x-show="sidebar" x-transition.opacity class="absolute inset-0 bg-black/50" @click="sidebar = false"></div>
        <div x-show="sidebar" x-transition:enter="transition duration-200" x-transition:enter-start="-translate-x-full rtl:translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="-translate-x-full rtl:translate-x-full"
             class="absolute inset-y-0 start-0 w-[280px] bg-background-secondary-default p-3 shadow-sidebar">
            @include('partials.sidebar')
        </div>
    </div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header x-data="{ scrolled: false }" x-init="scrolled = window.scrollY > 8" @scroll.window.throttle.100ms="scrolled = window.scrollY > 8"
                :class="scrolled ? 'lg:border-separator-border lg:bg-background-full/85 lg:backdrop-blur' : 'lg:border-transparent lg:bg-transparent lg:backdrop-blur-none'"
                class="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-separator-border bg-background-full/85 px-4 backdrop-blur transition-[background-color,border-color] duration-300">
            <button type="button" class="flex size-8 items-center justify-center rounded-lg text-foreground-icon-secondary hover:bg-background-secondary-hover lg:hidden" @click="sidebar = true" aria-label="{{ __('Menu') }}"><i class="ri-menu-line text-[20px]"></i></button>
            <div class="lg:hidden">@include('partials.logo')</div>
            <div class="ms-auto flex items-center gap-1">
                <form method="GET" action="{{ route('courses.index') }}" class="hidden md:block">
                    <x-ui.input name="q" size="small" icon="ri-search-line" :placeholder="__('Search courses…')" :value="request('q')" class="w-48" />
                </form>
                @include('partials.locale-switcher')
                @include('partials.theme-toggle')
                @auth
                    <a href="{{ route('notifications.index') }}" class="relative flex size-8 items-center justify-center rounded-lg text-foreground-icon-secondary hover:bg-background-secondary-hover" aria-label="{{ __('Notifications') }}">
                        <i class="ri-notification-3-line text-[18px]"></i>
                        @if (auth()->user()->unreadNotifications()->exists())<span class="absolute top-1.5 end-1.5 size-2 rounded-full bg-accent-500 ring-2 ring-background-full"></span>@endif
                    </a>
                @endauth
            </div>
        </header>

        <main id="main" class="mx-auto w-full {{ $width }} flex-1 px-4 pt-2 pb-12 lg:px-8">
            @if ($errors->any() && ! $hideErrors)
                <x-ui.notification type="error" class="mb-4" data-form-errors>{{ __('Please check the form for errors.') }}</x-ui.notification>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@endguest
@if ($lmsSettings['accessibility_widget'])
    {{-- Signed-in users: keep clear of the sidebar on large screens. --}}
    @include('partials.accessibility', ['offset' => auth()->check() ? 'lg:start-[300px]' : null])
@endif
<x-ui.toasts />
@stack('scripts')
</body>
</html>
