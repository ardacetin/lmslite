@include('home.heading', ['center' => true, 'light' => $light])
<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([['courses', __('Courses'), 'ri-book-open-line'], ['learners', __('Learners'), 'ri-user-smile-line'], ['batches', __('Batches'), 'ri-group-line'], ['certificates', __('Certificates issued'), 'ri-award-line']] as [$key, $label, $icon])
        <div x-data="counter({{ (int) ($data[$key] ?? 0) }})" @class(['flex flex-col items-center gap-1 rounded-2xl p-5 text-center',
            'bg-white/10 text-white' => $light, 'bg-background-primary-default shadow-xs border border-border-button-default' => ! $light])>
            <i @class([$icon, 'text-[22px]', 'text-white/80' => $light, 'text-accent-600' => ! $light])></i>
            <span class="text-display-4-bold tabular-nums" x-text="display">{{ number_format($data[$key] ?? 0) }}</span>
            <span @class(['text-body-medium', 'text-white/80' => $light, 'text-text-secondary' => ! $light])>{{ $label }}</span>
        </div>
    @endforeach
</div>
