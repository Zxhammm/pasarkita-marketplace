@if ($paginator->hasPages())
    <nav role="navigation" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-stone-500">
            Menampilkan <b class="text-ink">{{ $paginator->firstItem() }}</b>–<b class="text-ink">{{ $paginator->lastItem() }}</b> dari <b class="text-ink">{{ $paginator->total() }}</b>
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="flex h-9 w-9 items-center justify-center rounded-lg text-stone-300"><x-icon name="chevron-left" class="h-4 w-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="flex h-9 w-9 items-center justify-center rounded-lg bg-card text-stone-600 ring-1 ring-line hover:text-primary"><x-icon name="chevron-left" class="h-4 w-4" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-stone-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="flex h-9 min-w-9 items-center justify-center rounded-lg bg-primary px-2 text-sm font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="flex h-9 min-w-9 items-center justify-center rounded-lg bg-card px-2 text-sm font-semibold text-stone-600 ring-1 ring-line hover:text-primary">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="flex h-9 w-9 items-center justify-center rounded-lg bg-card text-stone-600 ring-1 ring-line hover:text-primary"><x-icon name="chevron-right" class="h-4 w-4" /></a>
            @else
                <span class="flex h-9 w-9 items-center justify-center rounded-lg text-stone-300"><x-icon name="chevron-right" class="h-4 w-4" /></span>
            @endif
        </div>
    </nav>
@endif
