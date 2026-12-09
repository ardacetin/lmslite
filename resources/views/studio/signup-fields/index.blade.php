<x-layouts.app :title="__('Sign-up form')" width="max-w-4xl">
    <x-ui.page-header :title="__('Sign-up form')" :description="__('Questions new learners answer when they create an account. Drag to reorder.')">
        <x-slot:actions>
            @if ($lmsSettings['allow_signup'])
                <x-ui.button :href="route('register')" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('Preview') }}</x-ui.button>
            @endif
            <x-ui.button :href="route('studio.signup-fields.create')" icon="ri-add-line">{{ __('New question') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @unless ($lmsSettings['allow_signup'])
        <x-ui.notification type="info" class="mt-5">{!! __('Sign up is turned off, so nobody sees this form right now. You can turn it on under :link.', ['link' => '<a href="'.route('studio.settings.edit').'" class="underline">'.e(__('Settings')).'</a>']) !!}</x-ui.notification>
    @endunless

    <div class="mt-5 flex flex-col gap-5" x-data="{
        async save(list) {
            await $nextTick();
            const ids = [...list.querySelectorAll('[data-id]')].map(el => Number(el.dataset.id));
            const res = await fetch(@js(route('studio.signup-fields.reorder')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ fields: ids }) });
            const json = await res.json().catch(() => ({}));
            $store.toasts.push(res.ok ? (json.message || @js(__('Order saved.'))) : @js(__('Could not save the order.')), res.ok ? 'success' : 'error');
        } }">
        <x-ui.card :title="__('Always asked')" :description="__('Needed to create the account, so they cannot be removed.')" :padding="false">
            <ul class="divide-y divide-separator-border">
                @foreach ([[__('Full name'), 'ri-user-line'], [__('Email'), 'ri-mail-line'], [__('Password'), 'ri-lock-password-line']] as [$label, $icon])
                    <li class="flex items-center gap-3 px-4 py-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-background-tertiary-default text-foreground-icon-secondary"><i class="{{ $icon }} text-[18px]"></i></span>
                        <span class="flex-1 text-body-medium text-text-primary">{{ $label }}</span>
                        <x-ui.chip icon="ri-lock-line">{{ __('Required') }}</x-ui.chip>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>

        <x-ui.card :title="__('Your questions')" :padding="false">
            @if ($fields->isEmpty())
                <x-ui.empty icon="ri-survey-line" :title="__('No extra questions yet')" :description="__('Add questions such as phone number, city, profession or how they heard about you.')">
                    <x-ui.button :href="route('studio.signup-fields.create')" icon="ri-add-line">{{ __('New question') }}</x-ui.button>
                </x-ui.empty>
            @else
                <ul class="divide-y divide-separator-border" x-ref="fields" x-sort="save($refs.fields)">
                    @foreach ($fields as $field)
                        <li data-id="{{ $field->id }}" x-sort:item="{{ $field->id }}" @class(['flex cursor-grab items-center gap-3 px-4 py-3', 'opacity-60' => ! $field->is_active])>
                            <i class="ri-draggable text-foreground-icon-quaternary"></i>
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-background-tertiary-default text-foreground-icon-secondary"><i class="{{ $field->type->icon() }} text-[18px]"></i></span>
                            <div class="min-w-0 flex-1" x-sort:ignore>
                                <a href="{{ route('studio.signup-fields.edit', $field) }}" class="block truncate text-body-semibold text-text-primary hover:underline">{{ $field->label }}</a>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <x-ui.chip>{{ $field->type->label() }}</x-ui.chip>
                                    @if ($field->required)<x-ui.chip color="orange">{{ __('Required') }}</x-ui.chip>@endif
                                    @unless ($field->is_active)<x-ui.chip icon="ri-eye-off-line">{{ __('Hidden') }}</x-ui.chip>@endunless
                                    <span class="text-caption-1-regular text-text-tertiary">{{ trans_choice(':count answer|:count answers', $field->answers_count) }}</span>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center" x-sort:ignore>
                                <x-ui.confirm-form :action="route('studio.signup-fields.toggle', $field)"><x-ui.button variant="ghost" size="small" :icon="$field->is_active ? 'ri-eye-line' : 'ri-eye-off-line'" icon-only>{{ $field->is_active ? __('Hide') : __('Show') }}</x-ui.button></x-ui.confirm-form>
                                <x-ui.button :href="route('studio.signup-fields.edit', $field)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button>
                                <x-ui.confirm-form :action="route('studio.signup-fields.destroy', $field)" method="DELETE"
                                    :confirm="$field->answers_count ? __('Delete this question and the :count answers given to it? To keep the answers, hide the question instead.', ['count' => $field->answers_count]) : __('Delete this question?')">
                                    <x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button>
                                </x-ui.confirm-form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>
</x-layouts.app>
