{{-- WeddingSphere pagination styled for the guest dashboard. --}}
@if ($paginator->hasPages())
    <nav class="inline-flex flex-wrap items-center gap-1" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="cursor-not-allowed rounded-md border border-line bg-white px-2.5 py-1 text-[11px] font-medium text-muted-2 opacity-60">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-md border border-line bg-white px-2.5 py-1 text-[11px] font-medium text-ink transition hover:bg-chip focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-wine/30">Previous</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1 text-[11px] text-muted">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" class="size-7 rounded-md bg-wine-dark text-center text-[11px] font-semibold leading-7 text-white shadow-sm shadow-wine/20">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="size-7 rounded-md border border-line bg-white text-center text-[11px] font-medium leading-7 text-ink transition hover:bg-chip focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-wine/30">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-md border border-line bg-white px-2.5 py-1 text-[11px] font-medium text-ink transition hover:bg-chip focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-wine/30">Next</a>
        @else
            <span class="cursor-not-allowed rounded-md border border-line bg-white px-2.5 py-1 text-[11px] font-medium text-muted-2 opacity-60">Next</span>
        @endif
    </nav>
@endif
