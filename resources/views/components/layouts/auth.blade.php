@props(['title' => null, 'description' => null, 'noindex' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen font-sans">
<main id="main" class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
    <div class="absolute top-4 end-4 flex items-center gap-1">
        @include('partials.locale-switcher')
        @include('partials.theme-toggle')
    </div>
    <div class="mb-6">@include('partials.logo')</div>
    <div class="w-full max-w-[400px] rounded-3xl border border-border-button-default bg-background-primary-default p-6 shadow-card sm:p-8">
        @isset($heading)
            <div class="mb-6 text-center">
                <h1 class="text-title-3-semibold text-text-primary">{{ $heading }}</h1>
                @isset($subheading)<p class="mt-1 text-body-regular text-text-secondary">{{ $subheading }}</p>@endisset
            </div>
        @endisset
        {{ $slot }}
    </div>
    @isset($footer)<div class="mt-6 text-center text-body-regular text-text-secondary">{{ $footer }}</div>@endisset
</main>
@if ($lmsSettings['accessibility_widget'])
    @include('partials.accessibility')
@endif
<x-ui.toasts />
</body>
</html>
