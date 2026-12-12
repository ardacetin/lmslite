@php
    $themes = ['accent' => 'from-accent-500 via-accent-600 to-indigo-800', 'ocean' => 'from-sky-500 via-cyan-600 to-blue-800', 'emerald' => 'from-emerald-500 via-teal-600 to-cyan-800', 'sunset' => 'from-orange-400 via-rose-500 to-fuchsia-700', 'violet' => 'from-violet-500 via-purple-600 to-indigo-800', 'midnight' => 'from-slate-700 via-slate-800 to-neutral-950'];
    $title = $slide->exists ? __('Edit slide') : __('New slide');
@endphp
<x-layouts.app :title="$title" width="max-w-4xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Homepage') => route('studio.home.index'), $title => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>

    <form data-unsaved method="POST" action="{{ $slide->exists ? route('studio.home.slides.update', $slide) : route('studio.home.slides.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 lg:grid-cols-[1fr_280px]"
          x-data="{ theme: @js(old('theme', $slide->theme)), title: @js(old('title', $slide->title)), subtitle: @js(old('subtitle', $slide->subtitle)), eyebrow: @js(old('eyebrow', $slide->eyebrow)) }">
        @csrf
        @if ($slide->exists) @method('PUT') @endif
        <div class="flex min-w-0 flex-col gap-5">
            {{-- Live preview --}}
            <div class="relative h-56 overflow-hidden rounded-3xl shadow-card">
                @if ($slide->image_url)
                    <img src="{{ $slide->image_url }}" alt="" class="absolute inset-0 size-full object-cover"><div class="absolute inset-0 bg-linear-to-r from-black/80 via-black/50 to-black/10"></div>
                @else
                    @foreach ($themes as $key => $cls)<div x-show="theme === @js($key)" class="absolute inset-0 bg-linear-to-br {{ $cls }}"></div>@endforeach
                    <div class="pointer-events-none absolute -end-16 -top-16 size-64 rounded-full bg-white/15 blur-3xl"></div>
                @endif
                <div class="relative flex h-full max-w-lg flex-col justify-center px-7 text-white">
                    <span x-show="eyebrow" class="mb-2 w-fit rounded-full bg-white/15 px-2.5 py-0.5 text-caption-2-semibold uppercase tracking-wider ring-1 ring-white/25" x-text="eyebrow"></span>
                    <p class="text-title-2-bold" x-text="title || @js(__('Slide title'))"></p>
                    <p class="mt-1 line-clamp-2 text-body-regular text-white/85" x-text="subtitle"></p>
                </div>
            </div>
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="eyebrow" :label="__('Small label')" :value="$slide->eyebrow" x-model="eyebrow" :hint="__('Optional, e.g. “New term”')" />
                    <x-ui.input name="title" :label="__('Title')" :value="$slide->title" required x-model="title" />
                    <x-ui.textarea name="subtitle" :label="__('Text')" rows="3" :value="$slide->subtitle" x-model="subtitle" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input name="button_label" :label="__('Button text')" :value="$slide->button_label" />
                        <x-ui.input name="button_url" :label="__('Button link')" :value="$slide->button_url" placeholder="/courses" />
                        <x-ui.input name="secondary_label" :label="__('Second button text')" :value="$slide->secondary_label" />
                        <x-ui.input name="secondary_url" :label="__('Second button link')" :value="$slide->secondary_url" placeholder="/batches" />
                    </div>
                    <x-ui.hint>{{ __('Links can be a page on this site (/courses) or a full address (https://…).') }}</x-ui.hint>
                </div>
            </x-ui.card>
        </div>
        <x-ui.card data-sticky class="lg:self-start">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="is_active" :checked="$slide->is_active" :label="__('Visible')" />
                <x-ui.field :label="__('Color theme')" name="theme">
                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($themes as $key => $cls)
                            <label class="cursor-pointer">
                                <input type="radio" name="theme" value="{{ $key }}" x-model="theme" class="peer sr-only">
                                <span class="block h-10 rounded-lg bg-linear-to-br {{ $cls }} ring-offset-2 ring-offset-background-primary-default peer-checked:ring-2 peer-checked:ring-accent-500"></span>
                            </label>
                        @endforeach
                    </div>
                </x-ui.field>
                <x-ui.field :label="__('Background image (optional)')" name="image" :hint="__('Replaces the color theme. Wide images work best (1600×600).')">
                    @if ($slide->image_url)<x-ui.checkbox name="remove_image" :label="__('Remove image')" />@endif
                    <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                </x-ui.field>
            </div>
            <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
