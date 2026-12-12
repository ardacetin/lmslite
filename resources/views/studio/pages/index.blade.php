<x-layouts.app :title="__('Pages')" width="max-w-5xl">
    <x-ui.page-header :title="__('Pages')" :description="__('Pages such as About us or Contact. Choose for each page whether it is linked from the top menu, the footer, or both.')">
        <x-slot:actions>
            <x-ui.button :href="route('studio.pages.create')" icon="ri-add-line">{{ __('New page') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $menuLabels = ['none' => __('Not in menu'), 'header' => __('Top menu'), 'footer' => __('Footer'), 'both' => __('Top menu and footer')];
    @endphp

    <x-ui.card :padding="false" class="mt-6">
        @if ($pages->isEmpty())
            <x-ui.empty icon="ri-pages-line" :title="__('No pages yet')" :description="__('Start from a template or with a blank page.')">
                <div class="flex flex-wrap justify-center gap-2">
                    <x-ui.button :href="route('studio.pages.create', ['template' => 'about'])" variant="secondary" icon="ri-team-line">{{ __('About us') }}</x-ui.button>
                    <x-ui.button :href="route('studio.pages.create', ['template' => 'contact'])" variant="secondary" icon="ri-mail-line">{{ __('Contact') }}</x-ui.button>
                    <x-ui.button :href="route('studio.pages.create')" icon="ri-add-line">{{ __('Blank page') }}</x-ui.button>
                </div>
            </x-ui.empty>
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Title') }}</th><th>{{ __('Status') }}</th><th>{{ __('Menu') }}</th><th>{{ __('Order') }}</th><th></th></x-slot:head>
                @foreach ($pages as $page)
                    <tr>
                        <td>
                            <a href="{{ route('studio.pages.edit', $page) }}" class="text-body-semibold text-text-primary hover:underline">{{ $page->title }}</a>
                            <div class="text-caption-1-regular text-text-tertiary">/{{ $page->slug }}</div>
                        </td>
                        <td>@if ($page->published)<x-ui.chip color="green">{{ __('Published') }}</x-ui.chip>@else<x-ui.chip>{{ __('Draft') }}</x-ui.chip>@endif</td>
                        <td class="whitespace-nowrap text-text-secondary">
                            @if ($page->menu === 'none')
                                <span class="text-text-tertiary">{{ $menuLabels['none'] }}</span>
                            @else
                                {{ $menuLabels[$page->menu] }}
                                @if ($page->menu_label)<div class="text-caption-1-regular text-text-tertiary">“{{ $page->menu_label }}”</div>@endif
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="flex items-center gap-1">
                                @foreach (['up' => 'ri-arrow-up-line', 'down' => 'ri-arrow-down-line'] as $direction => $icon)
                                    <form method="POST" action="{{ route('studio.pages.move', $page) }}">
                                        @csrf <input type="hidden" name="direction" value="{{ $direction }}">
                                        <x-ui.button variant="ghost" size="small" :icon="$icon" icon-only :disabled="$direction === 'up' ? $loop->parent->first : $loop->parent->last">{{ $direction === 'up' ? __('Move up') : __('Move down') }}</x-ui.button>
                                    </form>
                                @endforeach
                            </div>
                        </td>
                        <td class="text-end whitespace-nowrap">
                            <x-ui.button :href="$page->url()" variant="ghost" size="small" icon="ri-external-link-line" icon-only target="_blank">{{ __('View') }}</x-ui.button>
                            <x-ui.button :href="route('studio.pages.edit', $page)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    @if ($pages->isNotEmpty())
        <p class="mt-3 text-caption-1-regular text-text-tertiary">{{ __('The order applies to both menus. Privacy policy and terms of use are managed under Legal pages.') }}</p>
    @endif
</x-layouts.app>
