<x-layouts.app :title="__('Categories')" width="max-w-3xl">
    <x-ui.page-header :title="__('Categories')" />
    <x-ui.card :padding="false" class="mt-6">
        <div class="divide-y divide-separator-border">
            @forelse ($categories as $category)
                <div class="flex items-center gap-3 px-4 py-2.5" x-data="{ edit: false }">
                    <div class="min-w-0 flex-1">
                        <span x-show="!edit" class="text-body-medium text-text-primary">{{ $category->name }}</span>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('studio.categories.update', $category) }}" class="flex gap-2">@csrf @method('PUT')
                            <x-ui.input name="name" size="small" :value="$category->name" required /><x-ui.button size="small">{{ __('Save') }}</x-ui.button>
                        </form>
                    </div>
                    <span class="text-caption-1-medium text-text-tertiary">{{ trans_choice(':count course|:count courses', $category->courses_count) }}</span>
                    <x-ui.button type="button" variant="ghost" size="small" icon="ri-edit-line" icon-only @click="edit = !edit">{{ __('Edit') }}</x-ui.button>
                    <x-ui.confirm-form :action="route('studio.categories.destroy', $category)" method="DELETE" :confirm="__('Delete this category?')"><x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button></x-ui.confirm-form>
                </div>
            @empty
                <x-ui.empty icon="ri-price-tag-3-line" :title="__('No categories yet')" />
            @endforelse
        </div>
        <x-slot:footer>
            <form method="POST" action="{{ route('studio.categories.store') }}" class="flex w-full gap-2">@csrf
                <x-ui.input name="name" size="small" :placeholder="__('New category')" required class="flex-1" />
                <x-ui.button size="small" icon="ri-add-line">{{ __('Add') }}</x-ui.button>
            </form>
        </x-slot:footer>
    </x-ui.card>
</x-layouts.app>
