@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination') }}" class="flex items-center justify-between gap-3 pt-4">
        <p class="text-body-2-regular text-text-secondary">
            @if (method_exists($paginator, 'total'))
                {{ __(':first–:last of :total', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
            @endif
        </p>
        <div class="flex items-center gap-1">
            @php $btn = 'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-body-medium'; @endphp
            @if ($paginator->onFirstPage())
                <span class="{{ $btn }} text-text-disabled"><i class="ri-arrow-left-s-line rtl:-scale-x-100"></i></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $btn }} text-text-secondary hover:bg-background-secondary-hover"><i class="ri-arrow-left-s-line rtl:-scale-x-100"></i></a>
            @endif
            @if (isset($elements))
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="{{ $btn }} text-text-tertiary">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $btn }} bg-background-tertiary-default text-text-primary">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $btn }} text-text-secondary hover:bg-background-secondary-hover">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $btn }} text-text-secondary hover:bg-background-secondary-hover"><i class="ri-arrow-right-s-line rtl:-scale-x-100"></i></a>
            @else
                <span class="{{ $btn }} text-text-disabled"><i class="ri-arrow-right-s-line rtl:-scale-x-100"></i></span>
            @endif
        </div>
    </nav>
@endif
