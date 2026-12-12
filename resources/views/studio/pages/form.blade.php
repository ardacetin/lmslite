@php $heading = $page->exists ? $page->title : __('New page'); @endphp
<x-layouts.app :title="$heading" width="max-w-5xl">
    <x-ui.page-header :title="$heading">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Pages') => route('studio.pages.index'), $heading => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($page->exists)
                @if ($page->published)<x-ui.chip color="green" size="subtle">{{ __('Published') }}</x-ui.chip>@else<x-ui.chip size="subtle">{{ __('Draft') }}</x-ui.chip>@endif
                <x-ui.button :href="$page->url()" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('View') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $page->exists && $templates && blank($page->title))
        <div class="mt-5 flex flex-wrap items-center gap-2 rounded-2lg border border-separator-border bg-background-secondary-default px-4 py-3">
            <span class="me-1 text-body-2-medium text-text-secondary">{{ __('Start from a template:') }}</span>
            <x-ui.button :href="route('studio.pages.create', ['template' => 'about'])" variant="secondary" size="small" icon="ri-team-line">{{ __('About us') }}</x-ui.button>
            <x-ui.button :href="route('studio.pages.create', ['template' => 'contact'])" variant="secondary" size="small" icon="ri-mail-line">{{ __('Contact') }}</x-ui.button>
        </div>
    @endif

    <form method="POST" action="{{ $page->exists ? route('studio.pages.update', $page) : route('studio.pages.store') }}" class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        @csrf
        @if ($page->exists) @method('PUT') @endif
        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$page->title" required maxlength="160" />
                    <x-ui.textarea name="body" :label="__('Content')" rows="18" :value="$page->body" markdown data-min-height="420px" />
                </div>
            </x-ui.card>
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="slug" :label="__('Page address')" :value="$page->slug" maxlength="80" :hint="__('The page opens at :url. Leave empty to create it from the title.', ['url' => url('/').'/'.($page->slug ?: __('page-address'))])" />
                    <x-ui.textarea name="meta_description" :label="__('Description for search engines')" rows="2" maxlength="300" :value="$page->meta_description" :hint="__('Shown in search results and when the link is shared. Generated from the text when empty.')" />
                </div>
            </x-ui.card>
        </div>
        <div class="flex flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.switch name="published" :checked="$page->published" :label="__('Published')" :description="__('Drafts are only visible to admins.')" />
                    <x-ui.select name="menu" :label="__('Show in menu')" :value="$page->menu" :options="['none' => __('Not in menu'), 'header' => __('Top menu'), 'footer' => __('Footer'), 'both' => __('Top menu and footer')]" />
                    <x-ui.input name="menu_label" :label="__('Menu label')" :value="$page->menu_label" maxlength="60" :hint="__('A shorter name for the menu. The title is used when empty.')" />
                    <x-ui.input name="position" type="number" min="0" max="9999" :label="__('Menu order')" :value="$page->position" :hint="__('Lower numbers come first.')" />
                </div>
                <x-slot:footer>
                    @if ($page->exists)
                        <button type="submit" form="delete-page" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>
                    @endif
                    <x-ui.button icon="ri-save-line">{{ $page->exists ? __('Save') : __('Create page') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </div>
    </form>
    @if ($page->exists)
        <form id="delete-page" method="POST" action="{{ route('studio.pages.destroy', $page) }}" onsubmit="return confirm(@js(__('Delete this page? This cannot be undone.')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
