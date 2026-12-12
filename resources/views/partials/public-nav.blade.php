{{-- Visitor navigation: a compact bar floating off the top edge; a full-height panel on small screens. --}}
@php
    $links = array_values(array_filter([
        ['route' => 'courses.index', 'pattern' => 'courses.*', 'label' => __('Courses')],
        $lmsSettings['show_batches'] ? ['route' => 'batches.index', 'pattern' => 'batches.*', 'label' => __('Batches')] : null,
        $lmsSettings['show_programs'] ? ['route' => 'programs.index', 'pattern' => 'programs.*', 'label' => __('Programs')] : null,
        $lmsSettings['show_blog'] ? ['route' => 'blog.index', 'pattern' => 'blog.*', 'label' => __('Blog')] : null,
    ]));
    $links = array_map(fn ($l) => ['href' => route($l['route']), 'label' => $l['label'], 'current' => request()->routeIs($l['pattern'])], $links);
    foreach (\App\Models\Page::menuTree('header') as ['page' => $menuPage, 'children' => $children]) {
        $children = $children->map(fn ($c) => ['href' => $c->url(), 'label' => $c->menuTitle(), 'current' => $c->isCurrent()])->all();
        $links[] = ['href' => $menuPage->url(), 'label' => $menuPage->menuTitle(), 'children' => $children,
            'current' => $menuPage->isCurrent() || collect($children)->contains('current', true)];
    }
    $canSignup = $lmsSettings['allow_signup'] && Route::has('register');
@endphp
<div x-data="{ menu: false }" @keydown.escape.window="menu = false" x-effect="document.documentElement.classList.toggle('overflow-hidden', menu)">
    <nav aria-label="{{ __('Main') }}" class="fixed inset-x-3 top-3 z-50 mx-auto flex h-14 max-w-5xl items-center gap-2 rounded-2xl border border-border-button-white bg-background-full/75 px-3 shadow-card backdrop-blur-xl lg:w-fit lg:gap-6">
        <div class="shrink-0 ps-1">@include('partials.logo')</div>

        <ul class="hidden items-center gap-1 lg:flex">
            @foreach ($links as $link)
                @php $current = $link['current']; $kids = $link['children'] ?? []; @endphp
                @if ($kids)
                    <li class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" @focusout="$el.contains($event.relatedTarget) || (open = false)" @keydown.escape="open = false">
                        <div @class(['flex items-center rounded-lg transition-colors duration-300 ease-smooth',
                            'bg-background-secondary-default text-text-primary' => $current,
                            'text-text-secondary hover:bg-background-secondary-hover hover:text-text-primary' => ! $current])>
                            <a href="{{ $link['href'] }}" @if($current && ! collect($kids)->contains('current', true)) aria-current="page" @endif
                               class="rounded-s-lg py-2 ps-3 pe-1 text-body-medium outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring">{{ $link['label'] }}</a>
                            <button type="button" class="flex h-9 items-center rounded-e-lg pe-2 ps-0.5 outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring"
                                    @click="open = ! open" :aria-expanded="open.toString()" aria-expanded="false" aria-label="{{ __(':page submenu', ['page' => $link['label']]) }}">
                                <i class="ri-arrow-down-s-line text-[16px] transition-transform duration-300 ease-smooth" :class="open && 'rotate-180'" aria-hidden="true"></i>
                            </button>
                        </div>
                        <ul x-show="open" x-cloak x-transition.opacity.duration.200ms
                            class="absolute start-0 top-full z-10 mt-1 flex min-w-52 flex-col gap-0.5 rounded-2xl border border-border-button-white bg-background-full p-1.5 shadow-dropdown">
                            @foreach ($kids as $kid)
                                <li><a href="{{ $kid['href'] }}" @if($kid['current']) aria-current="page" @endif
                                       @class(['block rounded-lg px-3 py-2 text-body-medium outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring',
                                           'bg-background-secondary-default text-text-primary' => $kid['current'],
                                           'text-text-secondary hover:bg-background-secondary-hover hover:text-text-primary' => ! $kid['current']])>{{ $kid['label'] }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li>
                        <a href="{{ $link['href'] }}" @if($current) aria-current="page" @endif
                           @class(['rounded-lg px-3 py-2 text-body-medium transition-colors duration-300 ease-smooth outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring',
                               'bg-background-secondary-default text-text-primary' => $current,
                               'text-text-secondary hover:bg-background-secondary-hover hover:text-text-primary' => ! $current])>{{ $link['label'] }}</a>
                    </li>
                @endif
            @endforeach
        </ul>

        <div class="ms-auto flex items-center gap-1">
            <div class="hidden items-center gap-1 lg:flex">
                @include('partials.locale-switcher')
                @include('partials.theme-toggle')
                <span class="mx-1 h-5 w-px bg-separator-border" aria-hidden="true"></span>
                <x-ui.button variant="plain" size="small" :href="route('login')">{{ __('Log in') }}</x-ui.button>
            </div>
            @if ($canSignup)
                <x-ui.button size="small" :href="route('register')">{{ __('Sign up free') }}</x-ui.button>
            @else
                <x-ui.button size="small" :href="route('login')" class="lg:hidden">{{ __('Log in') }}</x-ui.button>
            @endif

            {{-- Menu toggle: two lines that turn into a cross. --}}
            <button type="button" class="relative flex size-8 items-center justify-center rounded-lg text-foreground-icon-primary outline-none hover:bg-background-secondary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring lg:hidden"
                    @click="menu = ! menu" :aria-expanded="menu" aria-controls="public-menu" aria-expanded="false" aria-label="{{ __('Menu') }}" :aria-label="menu ? @js(__('Close menu')) : @js(__('Menu'))">
                <span class="absolute h-0.5 w-4 rounded-full bg-current transition-transform duration-500 ease-smooth" :class="menu ? 'rotate-45' : '-translate-y-1'"></span>
                <span class="absolute h-0.5 w-4 rounded-full bg-current transition-transform duration-500 ease-smooth" :class="menu ? '-rotate-45' : 'translate-y-1'"></span>
            </button>
        </div>
    </nav>

    {{-- Mobile menu: full-height panel, links rise in one after another. --}}
    <div id="public-menu" x-cloak class="fixed inset-0 z-40 overflow-y-auto bg-background-full/95 px-6 pt-24 pb-10 backdrop-blur-2xl transition-[opacity,visibility] duration-300 ease-smooth lg:hidden"
         :class="menu ? 'visible opacity-100' : 'pointer-events-none invisible opacity-0'" :inert="! menu">
        @php
            $items = array_merge(
                $links,
                [['href' => route('login'), 'label' => __('Log in'), 'current' => request()->routeIs('login')]],
            );
        @endphp
        <ul class="flex flex-col gap-1">
            @foreach ($items as $i => $item)
                <li class="transition duration-500 ease-smooth motion-reduce:translate-y-0" style="transition-delay: {{ min($i * 60, 400) }}ms"
                    :class="menu ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0'">
                    <a href="{{ $item['href'] }}" @click="menu = false" @if($item['current']) aria-current="page" @endif
                       @class(['flex items-center justify-between rounded-xl px-3 py-3 text-2xl font-semibold tracking-tight outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring',
                           'text-accent-600 dark:text-accent-400' => $item['current'],
                           'text-text-primary hover:bg-background-secondary-hover' => ! $item['current']])>
                        {{ $item['label'] }}<i class="ri-arrow-right-up-line text-[20px] text-text-tertiary"></i>
                    </a>
                    @if (! empty($item['children']))
                        <ul class="mb-2 ms-3 flex flex-col border-s border-separator-border ps-3">
                            @foreach ($item['children'] as $kid)
                                <li><a href="{{ $kid['href'] }}" @click="menu = false" @if($kid['current']) aria-current="page" @endif
                                       @class(['block rounded-lg px-3 py-2 text-lg font-medium outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring',
                                           'text-accent-600 dark:text-accent-400' => $kid['current'],
                                           'text-text-secondary hover:bg-background-secondary-hover' => ! $kid['current']])>{{ $kid['label'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-8 flex items-center gap-2 border-t border-separator-border pt-6 transition duration-500 ease-smooth motion-reduce:translate-y-0"
             style="transition-delay: {{ min(count($items) * 60, 400) }}ms" :class="menu ? 'translate-y-0 opacity-100' : 'translate-y-6 opacity-0'">
            @include('partials.locale-switcher')
            @include('partials.theme-toggle')
        </div>
    </div>
</div>
