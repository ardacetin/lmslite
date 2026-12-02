@php
    use App\Enums\HomeBlockType;
    $type = $block->type;
    $title = ($block->exists ? __('Edit section') : __('New section')).' · '.$type->label();
    $hasBody = in_array($type, [HomeBlockType::Text, HomeBlockType::TextImage], true);
    $hasButton = ! in_array($type, [HomeBlockType::Features, HomeBlockType::Stats, HomeBlockType::Testimonials], true);
    $items = old('items', $block->items ?? []);
    while ($type === HomeBlockType::Features && count($items) < 4) { $items[] = ['icon' => 'ri-star-line', 'title' => '', 'text' => '']; }
@endphp
<x-layouts.app :title="$title" width="max-w-4xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Homepage') => route('studio.home.index'), $title => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>

    <form method="POST" action="{{ $block->exists ? route('studio.home.blocks.update', $block) : route('studio.home.blocks.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 lg:grid-cols-[1fr_280px]">
        @csrf
        @if ($block->exists) @method('PUT') @else <input type="hidden" name="type" value="{{ $type->value }}"> @endif
        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="eyebrow" :label="__('Small label')" :value="$block->eyebrow" />
                    <x-ui.input name="title" :label="__('Title')" :value="$block->title" :required="$type === HomeBlockType::Cta" />
                    <x-ui.textarea name="subtitle" :label="__('Subtitle')" rows="2" :value="$block->subtitle" />
                    @if ($hasBody)
                        <x-ui.textarea name="body" :label="__('Content')" rows="10" :value="$block->body" markdown />
                    @endif
                    @if ($hasButton)
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input name="button_label" :label="__('Button text')" :value="$block->button_label" />
                            <x-ui.input name="button_url" :label="__('Button link')" :value="$block->button_url" placeholder="/courses" />
                        </div>
                    @endif
                </div>
            </x-ui.card>

            @if ($type === HomeBlockType::Features)
                <div x-data="{ items: @js(array_values($items)), add() { if (this.items.length < 6) this.items.push({ icon: 'ri-star-line', title: '', text: '' }) } }">
                <x-ui.card :title="__('Cards')" :description="__('Up to 6 cards. Icons use Remix Icon names, e.g. ri-rocket-line.')">
                    <div class="flex flex-col gap-3">
                        <template x-for="(item, i) in items" :key="i">
                            <div class="grid gap-2 rounded-2lg bg-background-secondary-default p-3 sm:grid-cols-[150px_1fr_auto]">
                                <div class="flex items-center gap-2">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-background-primary-default text-foreground-icon-secondary"><i :class="item.icon" class="text-[18px]"></i></span>
                                    <input type="text" :name="`items[${i}][icon]`" x-model="item.icon" class="w-full rounded-lg bg-background-primary-default px-2 py-1.5 text-body-2-regular text-text-primary outline-none ring-1 ring-border-button-default">
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <input type="text" :name="`items[${i}][title]`" x-model="item.title" placeholder="{{ __('Title') }}" class="w-full rounded-lg bg-background-primary-default px-2.5 py-1.5 text-body-medium text-text-primary outline-none ring-1 ring-border-button-default">
                                    <input type="text" :name="`items[${i}][text]`" x-model="item.text" placeholder="{{ __('Short text') }}" class="w-full rounded-lg bg-background-primary-default px-2.5 py-1.5 text-body-2-regular text-text-secondary outline-none ring-1 ring-border-button-default">
                                </div>
                                <button type="button" @click="items.splice(i, 1)" class="self-start text-foreground-icon-tertiary hover:text-foreground-icon-error"><i class="ri-close-line text-[18px]"></i></button>
                            </div>
                        </template>
                        <div><x-ui.button type="button" variant="ghost" size="small" icon="ri-add-line" @click="add()" x-show="items.length < 6">{{ __('Add card') }}</x-ui.button></div>
                    </div>
                </x-ui.card>
                </div>
            @endif
        </div>

        <x-ui.card>
            <div class="flex flex-col gap-4">
                <x-ui.switch name="is_active" :checked="$block->is_active" :label="__('Visible')" />
                <x-ui.select name="background" :label="__('Background')" :value="$block->background" :options="['default' => __('None'), 'muted' => __('Muted background'), 'accent' => __('Accent background')]" />
                @if ($type->isDynamic())
                    <x-ui.input name="item_limit" type="number" min="1" max="12" :label="__('Number of items')" :value="$block->item_limit ?? ($type === HomeBlockType::Courses ? 6 : 3)" />
                    <x-ui.hint>{{ __('This section fills itself with the latest content from the site.') }}</x-ui.hint>
                @endif
                @if ($type === HomeBlockType::Stats)
                    <x-ui.hint>{{ __('Shows live counts of courses, learners, batches and certificates.') }}</x-ui.hint>
                @endif
                @if ($type === HomeBlockType::TextImage)
                    <x-ui.select name="image_position" :label="__('Image position')" :value="$block->image_position" :options="['right' => __('Right'), 'left' => __('Left')]" />
                    <x-ui.field :label="__('Image')" name="image" :hint="__('Without an image an illustration is shown.')">
                        @if ($block->image_url)
                            <img src="{{ $block->image_url }}" alt="" class="mb-2 aspect-[4/3] w-full rounded-2lg object-cover">
                            <x-ui.checkbox name="remove_image" :label="__('Remove image')" />
                        @endif
                        <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    </x-ui.field>
                @endif
            </div>
            <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
