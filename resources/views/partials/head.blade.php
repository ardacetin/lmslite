@php
    use App\Support\Seo;
    $seoTitle = $title ?? null;
    $seoDescription = Seo::description($description ?? null, $seoTitle);
    $seoCanonical = Seo::canonical();
    $seoImage = Seo::image($ogImage ?? null);
@endphp
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ Seo::title($seoTitle) }}</title>
<meta name="description" content="{{ $seoDescription }}">
@if (Seo::noindex($noindex ?? false))<meta name="robots" content="noindex, follow">@endif
<link rel="canonical" href="{{ $seoCanonical }}">
<meta property="og:site_name" content="{{ $lmsSettings['site_name'] }}">
<meta property="og:type" content="{{ $ogType ?? 'website' }}">
<meta property="og:title" content="{{ $seoTitle ?: $lmsSettings['site_name'] }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:locale" content="{{ Seo::ogLocale() }}">
@if ($seoImage)<meta property="og:image" content="{{ $seoImage }}">@endif
<meta name="twitter:card" content="{{ $seoImage ? 'summary_large_image' : 'summary' }}">
<script type="application/ld+json">{!! Seo::jsonLd(array_filter([
    '@type' => 'WebPage',
    'name' => $seoTitle ?: $lmsSettings['site_name'],
    'description' => $seoDescription,
    'url' => $seoCanonical,
    'inLanguage' => str_replace('_', '-', app()->getLocale()),
    'isPartOf' => ['@type' => 'WebSite', 'name' => $lmsSettings['site_name'], 'url' => route('home')],
])) !!}</script>
<script>
    try {
        const t = localStorage.getItem('theme');
        if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
    } catch (e) {}
    @if ($lmsSettings['accessibility_widget'])
    try {
        const a = JSON.parse(localStorage.getItem('a11y') || '{}'), h = document.documentElement;
        Object.keys(a).forEach(f => a[f] === true && /^[a-z]+$/.test(f) && h.classList.add('a11y-' + f));
        const n = parseInt(a.text, 10); if (n >= 1 && n <= 3) h.dataset.a11yText = n;
        const z = [1, 1.1, 1.25, 1.5, 1.75, 2][parseInt(a.zoomLevel, 10)]; if (z) h.style.setProperty('--a11y-zoom', z);
    } catch (e) {}
    @endif
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@if ($favicon = \App\Support\Brand::faviconUrl())
<link rel="icon" href="{{ $favicon }}">
@else
<link rel="icon" href="{{ route('favicon') }}" type="image/svg+xml">
@endif
@if ($brandCss = \App\Support\Brand::css())<style>{!! $brandCss !!}</style>@endif
<meta name="theme-color" content="{{ \App\Support\Brand::primary() }}">
@stack('head')
