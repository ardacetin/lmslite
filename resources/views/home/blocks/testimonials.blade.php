@if ($data->isNotEmpty())
    @include('home.heading', ['center' => true, 'light' => $light])
    <div @class(['grid gap-4', 'md:grid-cols-2' => $data->count() === 2, 'md:grid-cols-3' => $data->count() >= 3])>
        @foreach ($data as $review)
            <figure @class(['relative flex flex-col gap-4 rounded-2xl p-6', 'bg-white/10 text-white' => $light, 'border border-border-button-default bg-background-primary-default shadow-xs' => ! $light])>
                <i @class(['ri-double-quotes-l absolute end-5 top-4 text-[48px] leading-none', 'text-white/20' => $light, 'text-accent-500/15' => ! $light])></i>
                <x-ui.rating :value="$review->rating" />
                <blockquote @class(['text-body-regular', 'text-white/90' => $light, 'text-text-primary' => ! $light])>“{{ \Illuminate\Support\Str::limit($review->review, 220) }}”</blockquote>
                <figcaption class="mt-auto flex items-center gap-3">
                    <x-ui.avatar :user="$review->user" />
                    <span class="min-w-0">
                        <span @class(['block text-body-medium', 'text-text-primary' => ! $light])>{{ $review->user->name }}</span>
                        <a href="{{ route('courses.show', $review->course) }}" @class(['block truncate text-caption-1-regular hover:underline', 'text-white/70' => $light, 'text-text-tertiary' => ! $light])>{{ $review->course->title }}</a>
                    </span>
                </figcaption>
            </figure>
        @endforeach
    </div>
@endif
