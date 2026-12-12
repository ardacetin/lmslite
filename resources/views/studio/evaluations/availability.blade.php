@php use App\Models\EvaluatorSchedule; @endphp
<x-layouts.app :title="__('My availability')" width="max-w-4xl">
    <x-ui.page-header :title="__('My availability')" :description="__('Weekly slots learners can book for evaluations.')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Evaluations') => route('studio.evaluations.index'), __('My availability') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>
    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        <x-ui.card :title="__('Weekly slots')" :padding="false">
            @for ($day = 1; $day <= 7; $day++)
                <div class="flex items-start gap-4 border-b border-separator-border px-4 py-3 last:border-0">
                    <span class="w-28 shrink-0 pt-1 text-body-medium text-text-primary">{{ EvaluatorSchedule::dayName($day) }}</span>
                    <div class="flex flex-1 flex-wrap gap-2">
                        @forelse ($schedules->get($day, collect()) as $slot)
                            <span class="inline-flex items-center gap-1 rounded-lg bg-background-tertiary-default py-1 ps-2 pe-1 text-body-2-medium text-text-primary">
                                {{ substr($slot->start_time, 0, 5) }}–{{ substr($slot->end_time, 0, 5) }}
                                <x-ui.confirm-form :action="route('studio.availability.slots.destroy', $slot)" method="DELETE" :confirm="__('Delete this time slot?')"><button class="flex text-foreground-icon-tertiary hover:text-foreground-icon-error" aria-label="{{ __('Delete') }}"><i class="ri-close-line" aria-hidden="true"></i></button></x-ui.confirm-form>
                            </span>
                        @empty
                            <span class="pt-1 text-body-2-regular text-text-tertiary">—</span>
                        @endforelse
                    </div>
                </div>
            @endfor
            <x-slot:footer>
                <form method="POST" action="{{ route('studio.availability.slots.store') }}" class="flex w-full flex-wrap items-end gap-2">
                    @csrf
                    <div class="w-36"><x-ui.select name="day" size="small" :options="collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => EvaluatorSchedule::dayName($d)])" /></div>
                    <x-ui.input name="start_time" type="time" size="small" value="10:00" required />
                    <x-ui.input name="end_time" type="time" size="small" value="10:30" required />
                    <x-ui.button size="small" icon="ri-add-line">{{ __('Add slot') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.card>
        <x-ui.card :title="__('Time off')">
            <div class="flex flex-col gap-2">
                @forelse ($leaves as $leave)
                    <div class="flex items-center justify-between text-body-2-medium text-text-primary">
                        <span>{{ $leave->from->translatedFormat('d M') }} – {{ $leave->to->translatedFormat('d M Y') }}</span>
                        <x-ui.confirm-form :action="route('studio.availability.leave.destroy', $leave)" method="DELETE" :confirm="__('Delete this time off?')"><button class="text-foreground-icon-tertiary hover:text-foreground-icon-error" aria-label="{{ __('Delete') }}"><i class="ri-close-line" aria-hidden="true"></i></button></x-ui.confirm-form>
                    </div>
                @empty
                    <p class="text-body-2-regular text-text-tertiary">{{ __('No time off planned.') }}</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('studio.availability.leave.store') }}" class="mt-4 flex flex-col gap-2">
                @csrf
                <x-ui.input name="from" type="date" size="small" :label="__('From')" required />
                <x-ui.input name="to" type="date" size="small" :label="__('To')" required />
                <x-ui.button size="small" variant="secondary">{{ __('Add time off') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
