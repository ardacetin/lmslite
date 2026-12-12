<x-layouts.app :title="$page->title" width="max-w-md" noindex>
    <x-ui.card class="mt-8">
        <form method="POST" action="{{ route('pages.unlock', $page) }}" class="flex flex-col gap-4">
            @csrf
            <div class="flex flex-col items-center gap-3 text-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-background-secondary-default text-[24px] text-foreground-icon-secondary"><i class="ri-lock-line" aria-hidden="true"></i></span>
                <h1 class="text-title-3-semibold text-balance text-text-primary">{{ $page->title }}</h1>
                <p class="text-body-2-regular text-text-secondary">{{ __('This page is protected. Enter the password to read it.') }}</p>
            </div>
            <x-ui.input name="password" type="password" :label="__('Password')" required autofocus autocomplete="current-password" />
            <x-ui.button icon="ri-lock-unlock-line" class="w-full">{{ __('Open page') }}</x-ui.button>
        </form>
    </x-ui.card>
</x-layouts.app>
