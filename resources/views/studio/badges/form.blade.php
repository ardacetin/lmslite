<x-layouts.app :title="$badge->exists ? $badge->title : __('New badge')" width="max-w-4xl">
    <x-ui.page-header :title="$badge->exists ? $badge->title : __('New badge')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Badges') => route('studio.badges.index'), ($badge->exists ? $badge->title : __('New badge')) => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>
    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        <form data-unsaved method="POST" action="{{ $badge->exists ? route('studio.badges.update', $badge) : route('studio.badges.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($badge->exists) @method('PUT') @endif
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$badge->title" required />
                    <x-ui.textarea name="description" :label="__('Description')" rows="2" :value="$badge->description" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select name="trigger" :label="__('Awarded when')" :options="\App\Enums\BadgeTrigger::options()" :value="$badge->trigger" />
                        <x-ui.input name="threshold" type="number" min="1" :label="__('Threshold')" :value="$badge->threshold" :hint="__('e.g. 10 lessons completed. Optional.')" />
                        <x-ui.input name="icon" :label="__('Icon')" :value="$badge->icon" :hint="__('Remix Icon class, e.g. ri-medal-line')" required />
                        <x-ui.select name="color" :label="__('Color')" :options="array_combine(\App\Http\Controllers\Studio\BadgeController::COLORS, array_map('ucfirst', \App\Http\Controllers\Studio\BadgeController::COLORS))" :value="$badge->color" />
                    </div>
                    <x-ui.field :label="__('Image (optional)')" name="image">
                        <input type="file" name="image" accept="image/*" class="block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    </x-ui.field>
                    <x-ui.switch name="grant_only_once" :checked="$badge->grant_only_once" :label="__('Grant only once per learner')" />
                    <x-ui.switch name="enabled" :checked="$badge->enabled" :label="__('Enabled')" />
                </div>
                <x-slot:footer>
                    @if ($badge->exists)<button type="submit" form="delete-badge" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>@endif
                    <x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </form>
        @if ($badge->exists)
            <x-ui.card :title="__('Award manually')">
                <form method="POST" action="{{ route('studio.badges.assign', $badge) }}" class="flex flex-col gap-2">
                    @csrf
                    <x-ui.input name="email" type="email" size="small" :placeholder="__('Learner email')" required />
                    <x-ui.button size="small" icon="ri-medal-line">{{ __('Award') }}</x-ui.button>
                </form>
                <div class="mt-4 flex flex-col gap-2">
                    @foreach ($badge->assignments as $a)
                        <div class="flex items-center gap-2 text-body-2-medium"><x-ui.avatar :user="$a->user" size="xs" /><span class="flex-1 truncate">{{ $a->user->name }}</span><span class="text-caption-1-regular text-text-tertiary">{{ $a->issued_at->translatedFormat('d M') }}</span></div>
                    @endforeach
                </div>
            </x-ui.card>
            <form id="delete-badge" method="POST" action="{{ route('studio.badges.destroy', $badge) }}" onsubmit="return confirm(@js(__('Delete this badge?')))">@csrf @method('DELETE')</form>
        @endif
    </div>
</x-layouts.app>
