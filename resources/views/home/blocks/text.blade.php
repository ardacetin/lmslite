<div class="mx-auto max-w-3xl text-center">
    @include('home.heading', ['center' => true, 'light' => $light])
    @if ($block->body)<div @class(['prose-lms text-start text-[16px]', '[&_*]:!text-white' => $light])>{!! $block->body_html !!}</div>@endif
    @if ($block->button_label && $block->button_url)
        <div class="mt-6"><x-ui.button :href="$block->button_url" :variant="$light ? 'secondary' : 'primary'" iconRight="ri-arrow-right-line">{{ $block->button_label }}</x-ui.button></div>
    @endif
</div>
