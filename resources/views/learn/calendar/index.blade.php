@php
    use App\Services\CalendarService;
    use Illuminate\Support\Str;

    // Literal class names, so Tailwind picks them up.
    $pill = [
        'red' => 'bg-status-rose-background text-status-rose-text',
        'blue' => 'bg-status-blue-background text-status-blue-text',
        'orange' => 'bg-status-orange-background text-status-orange-text',
        'purple' => 'bg-status-purple-background text-status-purple-text',
        'green' => 'bg-status-lime-background text-status-lime-text',
    ];
    $dot = [
        'red' => 'bg-status-rose-text',
        'blue' => 'bg-status-blue-text',
        'orange' => 'bg-status-orange-text',
        'purple' => 'bg-status-purple-text',
        'green' => 'bg-status-lime-text',
    ];
    $visible = 3;
    $monthUrl = fn ($m) => route('calendar.index', ['month' => $m->format('Y-m')]);
    $timeRange = fn ($e) => $e->allDay ? __('All day') : ($e->end->gt($e->start) ? $e->start->format('H:i').'–'.$e->end->format('H:i') : $e->start->format('H:i'));
@endphp
<x-layouts.app :title="__('Calendar')">
    <div x-data="{ view: @js($view) ?? (window.matchMedia('(min-width: 768px)').matches ? 'month' : 'agenda'), links: @js(['today' => $monthUrl($today), 'prev' => $monthUrl($month->subMonth()), 'next' => $monthUrl($month->addMonth())]) }">
        <x-ui.page-header :title="__('Calendar')" :description="__('Live classes, schedules, due dates and evaluations in one place. Times are in :tz.', ['tz' => config('app.timezone')])">
            <x-slot:actions>
                <div class="inline-flex rounded-2lg bg-background-tertiary-default p-0.5" role="group" aria-label="{{ __('View') }}">
                    <button type="button" @click="view = 'month'" :aria-pressed="view === 'month'" :class="view === 'month' ? 'bg-background-primary-default text-text-primary shadow-xs' : 'text-text-secondary hover:text-text-primary'"
                            class="flex h-8 items-center gap-1 rounded-lg px-2.5 text-body-medium"><i class="ri-calendar-2-line" aria-hidden="true"></i>{{ __('Month') }}</button>
                    <button type="button" @click="view = 'agenda'" :aria-pressed="view === 'agenda'" :class="view === 'agenda' ? 'bg-background-primary-default text-text-primary shadow-xs' : 'text-text-secondary hover:text-text-primary'"
                            class="flex h-8 items-center gap-1 rounded-lg px-2.5 text-body-medium"><i class="ri-list-check" aria-hidden="true"></i>{{ __('Agenda') }}</button>
                </div>
                <x-ui.button variant="secondary" size="small" icon="ri-rss-line" x-on:click="$dispatch('open-modal', 'calendar-subscribe')" type="button">{{ __('Subscribe') }}</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        <x-ui.card :padding="false" class="mt-6">
            <div class="flex flex-wrap items-center gap-2 border-b border-separator-border px-4 py-3">
                <h2 class="me-auto text-headline-semibold text-text-primary first-letter:uppercase">{{ $month->translatedFormat('F Y') }}</h2>
                <x-ui.button variant="secondary" size="small" :href="$monthUrl($today)" x-bind:href="links.today + '&view=' + view">{{ __('Today') }}</x-ui.button>
                <x-ui.button variant="ghost" size="small" icon="ri-arrow-left-s-line" icon-only :href="$monthUrl($month->subMonth())" x-bind:href="links.prev + '&view=' + view">{{ __('Previous month') }}</x-ui.button>
                <x-ui.button variant="ghost" size="small" icon="ri-arrow-right-s-line" icon-only :href="$monthUrl($month->addMonth())" x-bind:href="links.next + '&view=' + view">{{ __('Next month') }}</x-ui.button>
            </div>

            {{-- Month grid --}}
            <div x-show="view === 'month'" x-cloak>
                <div class="grid grid-cols-7 border-b border-separator-border">
                    @foreach ($days->take(7) as $d)
                        <div class="px-2 py-1.5 text-center text-caption-1-semibold uppercase text-text-tertiary">{{ $d['date']->translatedFormat('D') }}</div>
                    @endforeach
                </div>
                <div class="grid grid-cols-7">
                    @foreach ($days as $d)
                        @php $date = $d['date']; $isToday = $date->isSameDay($today); $inMonth = $date->isSameMonth($month); @endphp
                        <div x-data="{ more: false }" @class(['min-h-24 min-w-0 border-b border-separator-border p-1 sm:min-h-28 sm:p-1.5', 'border-e' => $loop->iteration % 7 !== 0, 'bg-background-secondary-default/60' => ! $inMonth])>
                            <div class="mb-1 flex justify-end">
                                <span @class(['flex size-6 items-center justify-center rounded-full text-caption-1-medium tabular-nums',
                                    'bg-accent-600 text-white' => $isToday,
                                    'text-text-primary' => ! $isToday && $inMonth,
                                    'text-text-tertiary' => ! $isToday && ! $inMonth])>{{ $date->day }}</span>
                            </div>
                            <ul class="flex flex-col gap-0.5">
                                @foreach ($d['events'] as $event)
                                    <li @if ($loop->index >= $visible) x-show="more" x-cloak @endif>
                                        <a href="{{ $event->url }}" title="{{ $timeRange($event) }} · {{ $event->title }}"
                                           class="block truncate rounded-md px-1 py-0.5 text-caption-2-medium hover:opacity-80 {{ $pill[$event->color] ?? $pill['blue'] }}">
                                            @unless ($event->allDay)<span class="tabular-nums">{{ $event->start->format('H:i') }}</span>@endunless
                                            {{ $event->title }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($d['events']->count() > $visible)
                                <button type="button" @click="more = ! more" :aria-expanded="more"
                                        class="mt-0.5 w-full truncate rounded-md px-1 text-start text-caption-2-medium text-text-secondary hover:bg-background-secondary-hover">
                                    <span x-show="! more">{{ __('+:count more', ['count' => $d['events']->count() - $visible]) }}</span>
                                    <span x-show="more" x-cloak>{{ __('Show less') }}</span>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Agenda --}}
            <div x-show="view === 'agenda'" x-cloak>
                @forelse ($agenda as $d)
                    @php $date = $d['date']; @endphp
                    <section class="border-b border-separator-border last:border-0">
                        <h3 class="flex items-center gap-2 bg-background-secondary-default px-4 py-2 text-body-semibold text-text-primary">
                            {{ $date->translatedFormat('l, d F') }}
                            @if ($date->isSameDay($today))<x-ui.chip color="blue">{{ __('Today') }}</x-ui.chip>@endif
                        </h3>
                        <ul>
                            @foreach ($d['events'] as $event)
                                <li class="flex items-start gap-3 px-4 py-3">
                                    <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $dot[$event->color] ?? $dot['blue'] }}" aria-hidden="true"></span>
                                    <div class="w-20 shrink-0 text-body-2-medium tabular-nums text-text-secondary sm:w-24">{{ $timeRange($event) }}</div>
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ $event->url }}" class="text-body-medium text-text-primary hover:underline">{{ $event->title }}</a>
                                        <p class="text-caption-1-regular text-text-tertiary">{{ CalendarService::typeLabel($event->type) }}@if ($event->description) · {{ Str::limit(Str::before($event->description, "\n"), 80) }}@endif</p>
                                    </div>
                                    @if ($event->type === 'live_class' && $event->end->isFuture())
                                        <x-ui.button variant="ghost" size="small" icon="ri-calendar-event-line" icon-only :title="__('Add to calendar')" :href="route('calendar.live-class', Str::after($event->uid, 'live-class-'))">{{ __('Add to calendar') }}</x-ui.button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @empty
                    <x-ui.empty icon="ri-calendar-line" :title="__('Nothing scheduled this month')" :description="__('Live classes, due dates and evaluations will appear here.')" />
                @endforelse
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-separator-border px-4 py-3">
                @foreach (CalendarService::TYPES as $type => $meta)
                    <span class="flex items-center gap-1.5 text-caption-1-medium text-text-secondary">
                        <span class="size-2.5 rounded-full {{ $dot[$meta['color']] }}" aria-hidden="true"></span>{{ CalendarService::typeLabel($type) }}
                    </span>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    <x-ui.modal name="calendar-subscribe" :title="__('Subscribe to your calendar')" :description="__('Add this link to your calendar app to see your schedule there. It updates on its own.')" max-width="max-w-xl">
        <div class="flex flex-col gap-4">
            <div x-data="{ copied: false }" class="flex gap-2">
                <x-ui.input name="feed_url" :value="$feedUrl" readonly :aria-label="__('Calendar link')" x-ref="feed" x-on:focus="$el.select()" />
                <x-ui.button type="button" variant="secondary" icon="ri-file-copy-line"
                             x-on:click="navigator.clipboard.writeText($refs.feed.value).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                    <span x-show="! copied">{{ __('Copy') }}</span><span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                </x-ui.button>
            </div>
            <p class="text-caption-1-regular text-text-tertiary"><i class="ri-lock-line"></i> {{ __('Anyone with this link can see your schedule. Keep it private.') }}</p>

            <div class="flex flex-col divide-y divide-separator-border rounded-2lg border border-separator-border">
                <details class="group px-3 py-2">
                    <summary class="cursor-pointer text-body-medium text-text-primary">Google Calendar</summary>
                    <p class="mt-1">{{ __('Open Google Calendar on a computer. Next to "Other calendars", choose + and then "From URL". Paste the link and choose "Add calendar".') }}</p>
                </details>
                <details class="group px-3 py-2">
                    <summary class="cursor-pointer text-body-medium text-text-primary">Outlook</summary>
                    <p class="mt-1">{{ __('In Outlook on the web, go to Calendar, choose "Add calendar" and then "Subscribe from web". Paste the link, give it a name and choose "Import".') }}</p>
                </details>
                <details class="group px-3 py-2">
                    <summary class="cursor-pointer text-body-medium text-text-primary">Apple Calendar</summary>
                    <p class="mt-1">{{ __('On a Mac, choose File and then "New Calendar Subscription". On iPhone, go to Settings, Calendar, Accounts, "Add Account", Other and "Add Subscribed Calendar". Paste the link.') }}</p>
                </details>
            </div>
            <p class="text-caption-1-regular text-text-tertiary">{{ __('Calendar apps check for changes every few hours, so updates can take a while to show up.') }}</p>

            <div class="flex items-center justify-between gap-3 border-t border-separator-border pt-4">
                <p class="text-body-2-regular">{{ __('Shared the link by mistake? Reset it. The old link stops working.') }}</p>
                <x-ui.confirm-form :action="route('calendar.reset')" :confirm="__('Reset your calendar link? Calendars using the old link will stop updating.')">
                    <x-ui.button variant="secondary" size="small" icon="ri-refresh-line">{{ __('Reset link') }}</x-ui.button>
                </x-ui.confirm-form>
            </div>
        </div>
    </x-ui.modal>
</x-layouts.app>
