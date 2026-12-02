<x-layouts.app :title="__('Notifications')" width="max-w-3xl">
    <x-ui.page-header :title="__('Notifications')">
        <x-slot:actions>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<x-ui.button variant="secondary" size="small" icon="ri-check-double-line">{{ __('Mark all as read') }}</x-ui.button></form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.open', $n->id) }}" @class(['flex items-start gap-3 border-b border-separator-border px-4 py-3 last:border-0 hover:bg-background-secondary-hover', 'bg-accent-50/50 dark:bg-accent-950/20' => ! $n->read_at])>
                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-background-tertiary-default text-foreground-icon-secondary"><i class="{{ $n->data['icon'] ?? 'ri-notification-3-line' }}"></i></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-body-medium text-text-primary">{{ __($n->data['title'] ?? '', $n->data['params'] ?? []) }}</span>
                    <span class="text-caption-1-regular text-text-tertiary">{{ $n->created_at->diffForHumans() }}</span>
                </span>
                @unless ($n->read_at)<span class="mt-2 size-2 rounded-full bg-accent-500"></span>@endunless
            </a>
        @empty
            <x-ui.empty icon="ri-notification-off-line" :title="__('You are all caught up')" />
        @endforelse
    </x-ui.card>
    {{ $notifications->links() }}
</x-layouts.app>
