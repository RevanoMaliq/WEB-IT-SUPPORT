@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 border-t border-gray-100 px-4 py-3 text-sm">
        <div class="text-gray-500">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</div>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm opacity-50">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-secondary btn-sm">‹</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="hidden px-2 text-gray-500 sm:inline">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="btn btn-primary btn-sm hidden sm:inline-flex">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn btn-secondary btn-sm hidden sm:inline-flex">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-secondary btn-sm">›</a>
            @else
                <span class="btn btn-secondary btn-sm opacity-50">›</span>
            @endif
        </div>
    </nav>
@else
    @if ($paginator->total() > 0)
        <div class="border-t border-gray-100 px-4 py-3 text-sm text-gray-500">Total {{ $paginator->total() }} data</div>
    @endif
@endif
