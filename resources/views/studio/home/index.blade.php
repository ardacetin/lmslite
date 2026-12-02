@php use App\Enums\HomeBlockType; @endphp
<x-layouts.app :title="__('Homepage')" width="max-w-5xl">
    <x-ui.page-header :title="__('Homepage')" :description="__('Build the homepage from a slider and content sections. Drag to reorder.')">
        <x-slot:actions>
            <x-ui.button :href="route('home')" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('View homepage') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-6 flex flex-col gap-5" x-data="{
            async save(kind, list) {
                await $nextTick();
                const ids = [...list.querySelectorAll('[data-id]')].map(el => Number(el.dataset.id));
                const res = await fetch(@js(route('studio.home.reorder')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ [kind]: ids }) });
                const json = await res.json().catch(() => ({}));
                $store.toasts.push(json.message || @js(__('Could not save the order.')), res.ok ? 'success' : 'error');
            } }">

        {{-- Slider --}}
        <x-ui.card :title="__('Slider')" :description="__('Large rotating banners at the top of the homepage.')" :padding="false">
            <x-slot:actions><x-ui.button :href="route('studio.home.slides.create')" size="small" icon="ri-add-line">{{ __('New slide') }}</x-ui.button></x-slot:actions>
            @if ($slides->isEmpty())
                <x-ui.empty icon="ri-slideshow-line" :title="__('No slides')" :description="__('Without slides the homepage starts with the first section.')" />
            @else
                <ul class="divide-y divide-separator-border" x-ref="slides" x-sort="save('slides', $refs.slides)">
                    @foreach ($slides as $slide)
                        <li data-id="{{ $slide->id }}" x-sort:item="{{ $slide->id }}" @class(['flex cursor-grab items-center gap-3 px-4 py-3', 'opacity-50' => ! $slide->is_active])>
                            <i class="ri-draggable text-foreground-icon-quaternary"></i>
                            <div class="h-12 w-20 shrink-0 overflow-hidden rounded-lg">
                                @if ($slide->image_url)<img src="{{ $slide->image_url }}" alt="" class="size-full object-cover">@else<div class="size-full bg-linear-to-br {{ ['accent' => 'from-accent-500 to-indigo-800', 'ocean' => 'from-sky-500 to-blue-800', 'emerald' => 'from-emerald-500 to-cyan-800', 'sunset' => 'from-orange-400 to-fuchsia-700', 'violet' => 'from-violet-500 to-indigo-800', 'midnight' => 'from-slate-700 to-neutral-950'][$slide->theme] ?? 'from-accent-500 to-indigo-800' }}"></div>@endif
                            </div>
                            <div class="min-w-0 flex-1" x-sort:ignore>
                                <a href="{{ route('studio.home.slides.edit', $slide) }}" class="block truncate text-body-semibold text-text-primary hover:underline">{{ $slide->title }}</a>
                                <p class="truncate text-caption-1-regular text-text-tertiary">{{ $slide->subtitle }}</p>
                            </div>
                            <div class="flex shrink-0 items-center" x-sort:ignore>
                                <x-ui.confirm-form :action="route('studio.home.toggle', ['kind' => 'slides', 'id' => $slide->id])"><x-ui.button variant="ghost" size="small" :icon="$slide->is_active ? 'ri-eye-line' : 'ri-eye-off-line'" icon-only>{{ $slide->is_active ? __('Hide') : __('Show') }}</x-ui.button></x-ui.confirm-form>
                                <x-ui.button :href="route('studio.home.slides.edit', $slide)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                                <x-ui.confirm-form :action="route('studio.home.slides.destroy', $slide)" method="DELETE" :confirm="__('Delete this slide?')"><x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button></x-ui.confirm-form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        {{-- Sections --}}
        <x-ui.card :title="__('Sections')" :description="__('Content shown below the slider, top to bottom.')" :padding="false">
            <x-slot:actions>
                <x-ui.dropdown width="w-64">
                    <x-slot:trigger><x-ui.button type="button" size="small" icon="ri-add-line" iconRight="ri-arrow-down-s-line">{{ __('Add section') }}</x-ui.button></x-slot:trigger>
                    @foreach (HomeBlockType::cases() as $type)
                        <x-ui.dropdown-item :href="route('studio.home.blocks.create', ['type' => $type->value])" :icon="$type->icon()">{{ $type->label() }}</x-ui.dropdown-item>
                    @endforeach
                </x-ui.dropdown>
            </x-slot:actions>
            @if ($blocks->isEmpty())
                <x-ui.empty icon="ri-layout-row-line" :title="__('No sections')" />
            @else
                <ul class="divide-y divide-separator-border" x-ref="blocks" x-sort="save('blocks', $refs.blocks)">
                    @foreach ($blocks as $block)
                        <li data-id="{{ $block->id }}" x-sort:item="{{ $block->id }}" @class(['flex cursor-grab items-center gap-3 px-4 py-3', 'opacity-50' => ! $block->is_active])>
                            <i class="ri-draggable text-foreground-icon-quaternary"></i>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-background-tertiary-default text-foreground-icon-secondary"><i class="{{ $block->type->icon() }} text-[18px]"></i></span>
                            <div class="min-w-0 flex-1" x-sort:ignore>
                                <a href="{{ route('studio.home.blocks.edit', $block) }}" class="block truncate text-body-semibold text-text-primary hover:underline">{{ $block->title ?: $block->type->label() }}</a>
                                <div class="mt-0.5 flex items-center gap-1.5"><x-ui.chip :color="$block->type->color()">{{ $block->type->label() }}</x-ui.chip>@if ($block->background !== 'default')<x-ui.chip>{{ $block->background === 'accent' ? __('Accent background') : __('Muted background') }}</x-ui.chip>@endif</div>
                            </div>
                            <div class="flex shrink-0 items-center" x-sort:ignore>
                                <x-ui.confirm-form :action="route('studio.home.toggle', ['kind' => 'blocks', 'id' => $block->id])"><x-ui.button variant="ghost" size="small" :icon="$block->is_active ? 'ri-eye-line' : 'ri-eye-off-line'" icon-only>{{ $block->is_active ? __('Hide') : __('Show') }}</x-ui.button></x-ui.confirm-form>
                                <x-ui.button :href="route('studio.home.blocks.edit', $block)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                                <x-ui.confirm-form :action="route('studio.home.blocks.destroy', $block)" method="DELETE" :confirm="__('Delete this section?')"><x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button></x-ui.confirm-form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Options')">
            <form method="POST" action="{{ route('studio.home.options') }}" class="flex flex-wrap items-center justify-between gap-3">
                @csrf @method('PUT')
                <x-ui.switch name="home_show_proof" :checked="(bool) setting('home_show_proof')" :label="__('Show live numbers under the slider')" :description="__('Course, learner and certificate counts and the average rating, taken from the site.')" />
                <x-ui.button size="small" variant="secondary" icon="ri-save-line">{{ __('Save') }}</x-ui.button>
            </form>
        </x-ui.card>

        <div class="flex justify-end">
            <x-ui.confirm-form :action="route('studio.home.reset')" :confirm="__('Replace all slides and sections with the starter content? Your changes will be lost.')">
                <button type="submit" class="text-caption-1-medium text-text-tertiary hover:text-text-destructive">{{ __('Reset to starter content') }}</button>
            </x-ui.confirm-form>
        </div>
    </div>
</x-layouts.app>
