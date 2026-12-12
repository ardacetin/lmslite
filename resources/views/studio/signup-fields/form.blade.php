@php $editing = $field->exists; $title = $editing ? $field->label : __('New question'); @endphp
<x-layouts.app :title="$title" width="max-w-3xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Sign-up form') => route('studio.signup-fields.index'), $title => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>

    @php
        $type = old('type', $field->type?->value ?? 'text');
        $withOptions = collect(\App\Enums\SignupFieldType::cases())->filter->hasOptions()->map->value->values();
        $noPlaceholder = ['consent', 'radio', 'checkboxes', 'date'];
    @endphp
    <form data-unsaved method="POST" action="{{ $editing ? route('studio.signup-fields.update', $field) : route('studio.signup-fields.store') }}" class="mt-6"
          x-data="{ type: @js($type) }">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-ui.card>
            <div class="flex flex-col gap-4">
                <x-ui.input name="label" :label="__('Question')" :value="$field->label" required :placeholder="__('e.g. Phone number')" />

                <x-ui.field :label="__('Answer type')" name="type">
                    <div class="grid gap-2 sm:grid-cols-3">
                        @foreach (\App\Enums\SignupFieldType::cases() as $case)
                            <label class="flex cursor-pointer items-center gap-2 rounded-2lg p-2.5 ring-1 ring-inset transition-colors duration-200"
                                   :class="type === @js($case->value) ? 'bg-accent-50 ring-accent-500 dark:bg-accent-950' : 'ring-border-button-default hover:bg-background-secondary-hover'">
                                <input type="radio" name="type" value="{{ $case->value }}" x-model="type" class="sr-only">
                                <i class="{{ $case->icon() }} text-[18px] text-foreground-icon-secondary"></i>
                                <span class="text-body-2-medium text-text-primary">{{ $case->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-ui.field>

                <div x-show="@js($withOptions).includes(type)" x-cloak>
                    <x-ui.textarea name="options" :label="__('Options')" rows="5" :value="implode(PHP_EOL, $field->options ?? [])" :hint="__('One option per line, at least two.')" />
                </div>

                <div x-show="type === 'consent'" x-cloak>
                    <x-ui.notification type="info">{{ __('The question is shown next to a checkbox, e.g. "I would like to receive news about new courses". When it is required, the box must be ticked to sign up.') }}</x-ui.notification>
                </div>

                <div x-show="! @js($noPlaceholder).includes(type)">
                    <x-ui.input name="placeholder" :label="__('Placeholder')" :value="$field->placeholder" :hint="__('Optional example text shown inside the empty field.')" />
                </div>
                <x-ui.input name="help" :label="__('Help text')" :value="$field->help" :hint="__('Optional. Shown under the field.')" />

                <x-ui.divider />
                <x-ui.switch name="required" :checked="$field->required" :label="__('Required')" :description="__('Learners cannot sign up without answering.')" />
                <x-ui.switch name="is_active" :checked="$field->is_active ?? true" :label="__('Show on the sign-up form')" :description="__('Hidden questions keep the answers already given.')" />
            </div>
            <x-slot:footer>
                @if ($editing && $field->answers_count)
                    <span class="me-auto text-caption-1-regular text-text-tertiary">{{ trans_choice(':count answer|:count answers', $field->answers_count) }}</span>
                @endif
                <x-ui.button :href="route('studio.signup-fields.index')" variant="secondary">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button icon="ri-save-line">{{ $editing ? __('Save') : __('Add question') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
