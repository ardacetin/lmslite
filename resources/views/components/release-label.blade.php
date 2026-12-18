{{-- When a drip-released lesson opens: "Available today at 14:00", "Available in 3 days" or "Available on 21 Dec". --}}
@props(['at'])
@php
    $days = (int) today()->diffInDays($at->copy()->startOfDay());
    $text = match (true) {
        $days === 0 => __('Available today at :time', ['time' => $at->format('H:i')]),
        $days <= 7 => trans_choice('Available in :count day|Available in :count days', $days),
        default => __('Available on :date', ['date' => $at->translatedFormat($at->year === now()->year ? 'd M' : 'd M Y')]),
    };
@endphp
<span {{ $attributes }} title="{{ $at->translatedFormat('d F Y, H:i') }}">{{ $text }}</span>
