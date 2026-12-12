@php
    $heading = $page->exists ? $page->title : __('New page');
    $state = $page->exists ? $page->status() : 'new';
    $live = $page->exists && $page->isLive();
    $parentOptions = $parents->mapWithKeys(fn ($r) => [$r['page']->id => str_repeat('— ', $r['depth']).$r['page']->title])->all();
    $parentPath = $page->parent?->path;
    $visibility = old('visibility', $page->visibility ?? 'public');
    $publishAt = old('published_at', $page->published_at?->format('Y-m-d\TH:i'));
    $isFront = $page->exists && $page->isFrontPage();
@endphp
<x-layouts.app :title="$heading" width="max-w-6xl">
    <x-ui.page-header :title="$heading">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Pages') => route('studio.pages.index'), $heading => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($page->exists)
                @if ($isFront)<x-ui.chip color="blue" size="subtle" icon="ri-home-4-line">{{ __('Homepage') }}</x-ui.chip>@endif
                @if ($state === 'published')<x-ui.chip color="green" size="subtle">{{ __('Published') }}</x-ui.chip>
                @elseif ($state === 'scheduled')<x-ui.chip color="orange" size="subtle" icon="ri-time-line">{{ __('Scheduled') }}</x-ui.chip>
                @else<x-ui.chip size="subtle">{{ __('Draft') }}</x-ui.chip>@endif
                <x-ui.button :href="route('studio.pages.create', ['parent' => $page->id])" variant="ghost" icon="ri-add-line">{{ __('Add subpage') }}</x-ui.button>
                <x-ui.button :href="$page->url()" variant="secondary" icon="ri-eye-line" target="_blank">{{ $live ? __('View') : __('Preview') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $page->exists && $templates && blank($page->title))
        <div class="mt-5 flex flex-wrap items-center gap-2 rounded-2lg border border-separator-border bg-background-secondary-default px-4 py-3">
            <span class="me-1 text-body-2-medium text-text-secondary">{{ __('Start from a template:') }}</span>
            <x-ui.button :href="route('studio.pages.create', array_filter(['template' => 'about', 'parent' => $page->parent_id]))" variant="secondary" size="small" icon="ri-team-line">{{ __('About us') }}</x-ui.button>
            <x-ui.button :href="route('studio.pages.create', array_filter(['template' => 'contact', 'parent' => $page->parent_id]))" variant="secondary" size="small" icon="ri-mail-line">{{ __('Contact') }}</x-ui.button>
        </div>
    @endif

    <form data-unsaved method="POST" action="{{ $page->exists ? route('studio.pages.update', $page) : route('studio.pages.store') }}" enctype="multipart/form-data"
          class="mt-6 grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]"
          x-data="{ visibility: @js($visibility), date: @js((string) $publishAt), title: @js((string) old('title', $page->title)), slug: @js((string) old('slug', $page->slug)), seo: @js((string) old('seo_title', $page->seo_title)), meta: @js((string) old('meta_description', $page->meta_description)),
                    now: @js(now()->format('Y-m-d\TH:i')),
                    get future() { return this.date && this.date > this.now },
                    slugify(v) { return v.toLocaleLowerCase(@js(app()->getLocale())).replace(/ı/g, 'i').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80) } }">
        @csrf
        @if ($page->exists) @method('PUT') @endif

        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$page->title" required maxlength="160" x-model="title" :placeholder="__('Add title')" />
                    <x-ui.textarea name="body" :label="__('Content')" rows="20" :value="$page->body" rich data-min-height="480px" :placeholder="__('Write the page, or paste text from another document…')" />
                </div>
            </x-ui.card>

            <x-ui.card :title="__('Search engine optimization')">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-col gap-1 rounded-2lg border border-border-button-default p-4" aria-label="{{ __('Search result preview') }}">
                        <span class="text-caption-1-medium text-text-tertiary">{{ __('Search result preview') }}</span>
                        <span class="truncate text-caption-1-regular text-text-secondary" x-text="@js(url('/').'/'.($parentPath ? $parentPath.'/' : '')) + (slug || slugify(title) || @js(__('page-address')))"></span>
                        <span class="truncate text-headline-medium text-accent-700" x-text="(seo || title || @js(__('Page title'))) + @js(' · '.$lmsSettings['site_name'])"></span>
                        <span class="line-clamp-2 text-body-2-regular text-text-secondary" x-text="meta || @js(__('Generated from the text when empty.'))"></span>
                    </div>
                    <x-ui.input name="slug" :label="__('Page address')" :value="$page->slug" maxlength="80" x-model="slug" :placeholder="__('Created from the title')"
                        :hint="__('Only the last part of the address. Leave empty to create it from the title. Changing it breaks links that point to the old address.')" />
                    <div class="flex flex-col gap-1">
                        <x-ui.input name="seo_title" :label="__('SEO title')" :value="$page->seo_title" maxlength="160" x-model="seo" :hint="__('Shown in search results and browser tabs. Leave empty to use the page title.')" />
                        <span class="text-caption-1-regular" :class="(seo || title).length > 60 ? 'text-text-destructive' : 'text-text-tertiary'" x-text="(seo || title).length + ' / 60'"></span>
                    </div>
                    <div class="flex flex-col gap-1">
                        <x-ui.textarea name="meta_description" :label="__('Meta description')" rows="2" maxlength="300" :value="$page->meta_description" x-model="meta" :hint="__('Shown in search results and when the link is shared. Generated from the text when empty.')" />
                        <span class="text-caption-1-regular" :class="meta.length > 160 ? 'text-text-destructive' : 'text-text-tertiary'" x-text="meta.length + ' / 160'"></span>
                    </div>
                    <x-ui.switch name="noindex" :checked="$page->noindex" :label="__('Hide from search engines')" :description="__('Adds noindex and leaves the page out of the sitemap.')" />
                </div>
            </x-ui.card>
        </div>

        <div class="flex flex-col gap-5 lg:sticky lg:top-20 lg:-m-1 lg:max-h-[calc(100dvh-6rem)] lg:self-start lg:overflow-y-auto lg:overscroll-contain lg:p-1 lg:[scrollbar-width:thin]">
            {{-- Publish --}}
            <x-ui.card :title="__('Publish')">
                <div class="flex flex-col gap-4">
                    <dl class="flex flex-col gap-1.5 text-body-2-regular">
                        <div class="flex justify-between gap-2"><dt class="text-text-tertiary">{{ __('Status') }}</dt>
                            <dd class="text-text-primary">{{ match ($state) { 'published' => __('Published'), 'scheduled' => __('Scheduled'), 'draft' => __('Draft'), default => __('Not saved yet') } }}</dd></div>
                        @if ($page->exists)
                            <div class="flex justify-between gap-2"><dt class="text-text-tertiary">{{ __('Last modified') }}</dt>
                                <dd class="text-end text-text-primary">{{ $page->updated_at->translatedFormat('d M Y H:i') }}@if ($page->editor)<span class="block text-caption-1-regular text-text-tertiary">{{ $page->editor->name }}</span>@endif</dd></div>
                        @endif
                    </dl>

                    <fieldset class="flex flex-col gap-2">
                        <legend class="mb-1.5 text-body-2-semibold text-text-primary">{{ __('Visibility') }}</legend>
                        <x-ui.radio name="visibility" value="public" :checked="$visibility === 'public'" x-model="visibility" :label="__('Public')" />
                        <x-ui.radio name="visibility" value="members" :checked="$visibility === 'members'" x-model="visibility" :label="__('Members only (signed in)')" />
                        <x-ui.radio name="visibility" value="password" :checked="$visibility === 'password'" x-model="visibility" :label="__('Password protected')" />
                        <div x-show="visibility === 'password'" x-cloak class="ps-6">
                            <x-ui.input name="password" type="password" autocomplete="new-password" maxlength="100" :placeholder="__('Page password')" aria-label="{{ __('Page password') }}"
                                :hint="$page->getRawOriginal('password') ? __('Leave empty to keep the current password.') : __('Visitors enter this password to see the page.')" />
                        </div>
                    </fieldset>

                    <div class="flex flex-col gap-1.5">
                        <x-ui.input name="published_at" type="datetime-local" :label="__('Publish date')" :value="$publishAt" x-model="date"
                            :hint="__('Leave empty to publish now. A future date schedules the page.')" />
                    </div>

                    @if ($page->exists && $revisionCount)
                        <a href="{{ route('studio.pages.revisions', $page) }}" class="flex items-center gap-1.5 text-body-2-medium text-accent-600 hover:underline">
                            <i class="ri-history-line text-[16px]" aria-hidden="true"></i>{{ trans_choice(':count revision|:count revisions', $revisionCount, ['count' => $revisionCount]) }}
                        </a>
                    @endif
                </div>
                <x-slot:footer>
                    <div class="flex w-full flex-col gap-3">
                        <div class="flex items-center gap-2">
                            <x-ui.button name="intent" value="draft" variant="secondary" class="flex-1" formnovalidate>{{ $live ? __('Switch to draft') : __('Save draft') }}</x-ui.button>
                            <x-ui.button name="intent" value="publish" icon="ri-send-plane-line" class="flex-1" :data-save-shortcut="$live">
                                <span x-text="future ? @js(__('Schedule publication')) : @js($live ? __('Update') : __('Publish'))">{{ $live ? __('Update') : __('Publish') }}</span>
                            </x-ui.button>
                        </div>
                        @if ($page->exists)
                            <button type="submit" form="trash-page" class="self-start text-body-2-medium text-text-destructive hover:underline">{{ __('Move to trash') }}</button>
                        @endif
                    </div>
                </x-slot:footer>
            </x-ui.card>

            {{-- Page attributes --}}
            <x-ui.card :title="__('Page attributes')">
                <div class="flex flex-col gap-4">
                    <x-ui.select name="parent_id" :label="__('Parent page')" :value="$page->parent_id" :options="$parentOptions" :placeholder="__('(no parent)')"
                        :hint="__('Subpages open under the parent page\'s address and appear under it in the menu.')" />
                    <x-ui.select name="template" :label="__('Template')" :value="$page->template ?? 'default'" :options="[
                        'default' => __('Default (reading width)'),
                        'wide' => __('Wide'),
                        'sidebar' => __('With section menu'),
                        'blank' => __('Blank (no title or breadcrumb)'),
                    ]" />
                    <x-ui.input name="position" type="number" min="0" max="9999" :label="__('Order')" :value="$page->position" :hint="__('Lower numbers come first, in menus and lists.')" />
                    <x-ui.checkbox name="front_page" :checked="$isFront" :label="__('Use as homepage')" :description="__('The site\'s homepage shows this page. It must be published and public.')" />
                </div>
            </x-ui.card>

            {{-- Menu --}}
            <x-ui.card :title="__('Menu')">
                <div class="flex flex-col gap-4">
                    <x-ui.select name="menu" :label="__('Show in menu')" :value="$page->menu ?? 'none'" :options="['none' => __('Not in menu'), 'header' => __('Top menu'), 'footer' => __('Footer'), 'both' => __('Top menu and footer')]" />
                    <x-ui.input name="menu_label" :label="__('Menu label')" :value="$page->menu_label" maxlength="60" :hint="__('A shorter name for the menu. The title is used when empty.')" />
                </div>
            </x-ui.card>

            {{-- Featured image --}}
            <x-ui.card :title="__('Featured image')">
                <div class="flex flex-col gap-3" x-data="{ preview: null }">
                    @if ($page->featured_image_url)
                        <img src="{{ $page->featured_image_url }}" alt="" class="aspect-video w-full rounded-2lg object-cover" x-show="! preview">
                        <x-ui.checkbox name="remove_featured_image" :label="__('Remove image')" />
                    @endif
                    <img :src="preview" alt="" class="aspect-video w-full rounded-2lg object-cover" x-show="preview" x-cloak>
                    <input type="file" data-no-preview name="featured_image" accept="image/jpeg,image/png,image/webp,image/gif" aria-label="{{ __('Featured image') }}"
                           @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                           class="block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    <x-ui.hint>{{ __('Shown at the top of the page and when the link is shared. JPG, PNG, WebP or GIF, up to 5 MB.') }}</x-ui.hint>
                    @error('featured_image')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                </div>
            </x-ui.card>
        </div>
    </form>
    @if ($page->exists)
        <form id="trash-page" method="POST" action="{{ route('studio.pages.destroy', $page) }}" onsubmit="return confirm(@js(__('Move this page to the trash? You can restore it from there.')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
