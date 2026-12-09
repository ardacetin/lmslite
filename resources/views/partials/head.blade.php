<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ isset($title) && $title ? $title.' · ' : '' }}{{ $lmsSettings['site_name'] }}</title>
<script>
    try {
        const t = localStorage.getItem('theme');
        if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
    } catch (e) {}
    @if ($lmsSettings['accessibility_widget'])
    try {
        const a = JSON.parse(localStorage.getItem('a11y') || '{}'), h = document.documentElement;
        ['contrast', 'links', 'spacing', 'motion', 'focus', 'cursor'].forEach(f => a[f] === true && h.classList.add('a11y-' + f));
        const n = parseInt(a.text, 10); if (n >= 1 && n <= 3) h.dataset.a11yText = n;
    } catch (e) {}
    @endif
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@if ($favicon = \App\Support\Brand::faviconUrl())<link rel="icon" href="{{ $favicon }}">@endif
@if ($brandCss = \App\Support\Brand::css())<style>{!! $brandCss !!}</style>@endif
<meta name="theme-color" content="{{ \App\Support\Brand::primary() }}">
@stack('head')
