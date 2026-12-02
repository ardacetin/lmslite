<x-layouts.app :title="__('Schedule evaluation')" width="max-w-3xl">
    <x-ui.page-header :title="__('Schedule evaluation')" :description="__('Pick a slot with :name for :course.', ['name' => $course->evaluator->name, 'course' => $course->title])">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[$course->title => route('courses.show', $course), __('Evaluation') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>
    @error('slot')<x-ui.notification type="error" class="mt-4">{{ $message }}</x-ui.notification>@enderror
    <form method="POST" action="{{ route('evaluations.store', $course) }}" class="mt-6 flex flex-col gap-4">
        @csrf
        @forelse ($slots as $date => $daySlots)
            <x-ui.card :title="\Illuminate\Support\Carbon::parse($date)->translatedFormat('l, d F Y')">
                <div class="flex flex-wrap gap-2">
                    @foreach ($daySlots as $slot)
                        <label class="cursor-pointer">
                            <input type="radio" name="slot" value="{{ $slot['date'] }}|{{ $slot['start_time'] }}" class="peer sr-only" required>
                            <span class="inline-flex rounded-2lg border border-border-button-default px-3 py-2 text-body-medium text-text-primary hover:bg-background-secondary-hover peer-checked:border-accent-500 peer-checked:bg-accent-500 peer-checked:text-white">{{ $slot['start_time'] }} – {{ $slot['end_time'] }}</span>
                        </label>
                    @endforeach
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty icon="ri-calendar-close-line" :title="__('No free slots')" :description="__('The evaluator has no available slots in the next three weeks. Please check back later.')" /></x-ui.card>
        @endforelse
        @if ($slots->isNotEmpty())<div><x-ui.button icon="ri-calendar-check-line">{{ __('Book slot') }}</x-ui.button></div>@endif
    </form>
</x-layouts.app>
