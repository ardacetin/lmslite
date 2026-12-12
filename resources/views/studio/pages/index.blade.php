<x-layouts.app :title="__('Pages')" width="max-w-6xl">
    <x-ui.page-header :title="__('Pages')" :description="__('Pages such as About us or Contact, organised in a tree. Choose for each page whether it is linked from the top menu, the footer, or both.')">
        <x-slot:actions>
            <x-ui.button :href="route('studio.pages.create')" icon="ri-add-line">{{ __('New page') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $menuLabels = ['none' => __('Not in menu'), 'header' => __('Top menu'), 'footer' => __('Footer'), 'both' => __('Top menu and footer')];
        $tabs = collect(['all' => __('All'), 'published' => __('Published'), 'draft' => __('Drafts'), 'scheduled' => __('Scheduled'), 'trash' => __('Trash')])
            ->reject(fn ($label, $key) => in_array($key, ['scheduled', 'trash'], true) && ! $counts[$key] && $status !== $key)
            ->map(fn ($label, $key) => ['label' => $label, 'href' => route('studio.pages.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search ?: null])), 'active' => $status === $key, 'count' => $counts[$key]])
            ->values()->all();
        $trash = $status === 'trash';
        $sortable = $status === 'all' && $search === '';
        $frontPage = $frontPageId ? \App\Models\Page::find($frontPageId) : null;
    @endphp

    <div class="mt-6 flex flex-col gap-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.tabs :items="$tabs" class="sm:border-0" />
            <form method="GET" class="flex items-center gap-2" role="search">
                @if ($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
                <x-ui.input name="q" icon="ri-search-line" :value="$search" :placeholder="__('Search pages…')" class="sm:w-64" />
                @if ($search)<x-ui.button :href="route('studio.pages.index', array_filter(['status' => $status === 'all' ? null : $status]))" variant="ghost" icon="ri-close-line" icon-only>{{ __('Clear search') }}</x-ui.button>@endif
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2 rounded-2lg border border-border-button-default bg-background-secondary-default px-3 py-2 text-body-2-regular text-text-secondary">
            <i class="ri-home-4-line text-[18px] text-foreground-icon-secondary" aria-hidden="true"></i>
            @if ($frontPage)
                {!! __('The homepage shows the page :title.', ['title' => '<a href="'.e(route('studio.pages.edit', $frontPage)).'" class="text-body-2-semibold text-text-primary hover:underline">'.e($frontPage->title).'</a>']) !!}
                <x-ui.confirm-form :action="route('studio.pages.front.reset')" method="DELETE" class="ms-auto">
                    <x-ui.button variant="ghost" size="small">{{ __('Use the default homepage') }}</x-ui.button>
                </x-ui.confirm-form>
            @else
                {{ __('The homepage shows the default layout. Any published page can be set as the homepage instead.') }}
            @endif
        </div>

        <x-ui.card :padding="false">
            @if ($rows->isEmpty())
                @if ($status === 'all' && $search === '')
                    <x-ui.empty icon="ri-pages-line" :title="__('No pages yet')" :description="__('Start from a template or with a blank page.')">
                        <div class="flex flex-wrap justify-center gap-2">
                            <x-ui.button :href="route('studio.pages.create', ['template' => 'about'])" variant="secondary" icon="ri-team-line">{{ __('About us') }}</x-ui.button>
                            <x-ui.button :href="route('studio.pages.create', ['template' => 'contact'])" variant="secondary" icon="ri-mail-line">{{ __('Contact') }}</x-ui.button>
                            <x-ui.button :href="route('studio.pages.create')" icon="ri-add-line">{{ __('Blank page') }}</x-ui.button>
                        </div>
                    </x-ui.empty>
                @else
                    <x-ui.empty icon="ri-search-line" :title="$trash ? __('The trash is empty') : __('No pages found')" :description="$trash ? __('Pages you delete stay here until you delete them permanently.') : __('Try a different search or tab.')" />
                @endif
            @else
                <form id="bulk-form" method="POST" action="{{ route('studio.pages.bulk') }}" class="flex flex-wrap items-center gap-2 border-b border-separator-border px-4 py-3"
                      x-data="{ action: '' }" @submit="if (! action) { $event.preventDefault(); return } if (action === 'delete' && ! confirm(@js(__('Delete the selected pages permanently? This cannot be undone.')))) $event.preventDefault()">
                    @csrf
                    <div class="w-52">
                        <x-ui.select name="action" size="small" x-model="action" :placeholder="__('Bulk actions')" :options="$trash
                            ? ['restore' => __('Restore'), 'delete' => __('Delete permanently')]
                            : ['publish' => __('Publish'), 'draft' => __('Switch to draft'), 'trash' => __('Move to trash')]" />
                    </div>
                    <x-ui.button variant="secondary" size="small">{{ __('Apply') }}</x-ui.button>
                    <span class="ms-auto text-caption-1-regular text-text-tertiary">{{ trans_choice(':count page|:count pages', $rows->count(), ['count' => $rows->count()]) }}</span>
                </form>
                <x-ui.table x-data="{ all: false }">
                    <x-slot:head>
                        <th class="w-10"><input type="checkbox" class="size-4 accent-accent-600" aria-label="{{ __('Select all') }}" x-model="all" @change="$root.querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = all)"></th>
                        <th>{{ __('Title') }}</th>
                        <th class="hidden md:table-cell">{{ __('Author') }}</th>
                        <th class="hidden lg:table-cell">{{ __('Menu') }}</th>
                        <th>{{ __('Date') }}</th>
                        @if ($sortable)<th class="w-20"><span class="sr-only">{{ __('Order') }}</span></th>@endif
                    </x-slot:head>
                    @foreach ($rows as ['page' => $page, 'depth' => $depth])
                        @php
                            $state = $page->status();
                            $siblings = $sortable ? $rows->filter(fn ($r) => $r['page']->parent_id === $page->parent_id)->values() : collect();
                            $position = $siblings->search(fn ($r) => $r['page']->is($page));
                        @endphp
                        <tr class="group">
                            <td class="align-top"><input type="checkbox" name="ids[]" value="{{ $page->id }}" form="bulk-form" class="size-4 accent-accent-600" aria-label="{{ __('Select :title', ['title' => $page->title]) }}"></td>
                            <td class="align-top">
                                <div class="flex flex-wrap items-center gap-1.5" style="padding-inline-start: {{ $depth * 1.25 }}rem">
                                    @if ($depth)<span class="text-text-tertiary" aria-hidden="true">—</span>@endif
                                    @if ($trash)
                                        <span class="text-body-semibold text-text-primary">{{ $page->title }}</span>
                                    @else
                                        <a href="{{ route('studio.pages.edit', $page) }}" class="text-body-semibold text-text-primary hover:underline">{{ $page->title }}</a>
                                    @endif
                                    @if ($page->id === $frontPageId)<x-ui.chip color="blue" icon="ri-home-4-line">{{ __('Homepage') }}</x-ui.chip>@endif
                                    @if ($state === 'draft')<x-ui.chip>{{ __('Draft') }}</x-ui.chip>@endif
                                    @if ($state === 'scheduled')<x-ui.chip color="orange" icon="ri-time-line">{{ __('Scheduled') }}</x-ui.chip>@endif
                                    @if ($page->visibility === 'password')<x-ui.chip icon="ri-lock-line">{{ __('Password') }}</x-ui.chip>@endif
                                    @if ($page->visibility === 'members')<x-ui.chip icon="ri-user-line">{{ __('Members only') }}</x-ui.chip>@endif
                                </div>
                                <div class="text-caption-1-regular text-text-tertiary" style="padding-inline-start: {{ $depth * 1.25 }}rem">/{{ $page->path }}</div>
                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-caption-1-medium opacity-100 transition-opacity duration-200 md:opacity-0 md:group-hover:opacity-100 md:group-focus-within:opacity-100" style="padding-inline-start: {{ $depth * 1.25 }}rem">
                                    @if ($trash)
                                        <x-ui.confirm-form :action="route('studio.pages.restore', $page->slug)"><button class="text-accent-600 hover:underline">{{ __('Restore') }}</button></x-ui.confirm-form>
                                        <x-ui.confirm-form :action="route('studio.pages.force-delete', $page->slug)" method="DELETE" :confirm="__('Delete “:title” permanently? This cannot be undone.', ['title' => $page->title])"><button class="text-text-destructive hover:underline">{{ __('Delete permanently') }}</button></x-ui.confirm-form>
                                    @else
                                        <a href="{{ route('studio.pages.edit', $page) }}" class="text-accent-600 hover:underline">{{ __('Edit') }}</a>
                                        <a href="{{ $page->url() }}" target="_blank" class="text-accent-600 hover:underline">{{ $page->isLive() ? __('View') : __('Preview') }}</a>
                                        <x-ui.confirm-form :action="route('studio.pages.duplicate', $page)"><button class="text-accent-600 hover:underline">{{ __('Duplicate') }}</button></x-ui.confirm-form>
                                        <a href="{{ route('studio.pages.create', ['parent' => $page->id]) }}" class="text-accent-600 hover:underline">{{ __('Add subpage') }}</a>
                                        @if ($page->id !== $frontPageId && $page->isLive() && $page->visibility === 'public')
                                            <x-ui.confirm-form :action="route('studio.pages.front', $page)"><button class="text-accent-600 hover:underline">{{ __('Set as homepage') }}</button></x-ui.confirm-form>
                                        @endif
                                        <x-ui.confirm-form :action="route('studio.pages.destroy', $page)" method="DELETE"><button class="text-text-destructive hover:underline">{{ __('Trash') }}</button></x-ui.confirm-form>
                                    @endif
                                </div>
                            </td>
                            <td class="hidden align-top text-text-secondary md:table-cell">{{ $page->author?->name ?? '—' }}</td>
                            <td class="hidden align-top whitespace-nowrap text-text-secondary lg:table-cell">
                                @if ($page->menu === 'none')
                                    <span class="text-text-tertiary">{{ $menuLabels['none'] }}</span>
                                @else
                                    {{ $menuLabels[$page->menu] }}
                                    @if ($page->menu_label)<div class="text-caption-1-regular text-text-tertiary">“{{ $page->menu_label }}”</div>@endif
                                @endif
                            </td>
                            <td class="align-top whitespace-nowrap text-body-2-regular">
                                @if ($trash)
                                    <div class="text-text-secondary">{{ __('Trashed') }}</div><div class="text-text-tertiary">{{ $page->deleted_at->translatedFormat('d M Y') }}</div>
                                @elseif ($state === 'published')
                                    <div class="text-text-secondary">{{ __('Published') }}</div><div class="text-text-tertiary">{{ $page->published_at?->translatedFormat('d M Y') }}</div>
                                @elseif ($state === 'scheduled')
                                    <div class="text-text-secondary">{{ __('Scheduled') }}</div><div class="text-text-tertiary">{{ $page->published_at->translatedFormat('d M Y H:i') }}</div>
                                @else
                                    <div class="text-text-secondary">{{ __('Last modified') }}</div><div class="text-text-tertiary">{{ $page->updated_at->translatedFormat('d M Y') }}</div>
                                @endif
                            </td>
                            @if ($sortable)
                                <td class="align-top whitespace-nowrap">
                                    <div class="flex items-center gap-1">
                                        @foreach (['up' => 'ri-arrow-up-line', 'down' => 'ri-arrow-down-line'] as $direction => $icon)
                                            <form method="POST" action="{{ route('studio.pages.move', $page) }}">
                                                @csrf <input type="hidden" name="direction" value="{{ $direction }}">
                                                <x-ui.button variant="ghost" size="small" :icon="$icon" icon-only :disabled="$direction === 'up' ? $position === 0 : $position === $siblings->count() - 1">{{ $direction === 'up' ? __('Move up') : __('Move down') }}</x-ui.button>
                                            </form>
                                        @endforeach
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
        @if ($rows->isNotEmpty() && ! $trash)
            <p class="text-caption-1-regular text-text-tertiary">{{ __('Subpages appear under their parent page in the menu. Privacy policy and terms of use are managed under Legal pages.') }}</p>
        @endif
    </div>
</x-layouts.app>
