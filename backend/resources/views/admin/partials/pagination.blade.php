@if ($paginator->isEmpty() && $paginator->total())
    <a href="{{ $paginator->url(1) }}" class="admin-action mt-3">Kembali ke halaman pertama</a>
@elseif ($paginator->hasPages())
    <nav aria-label="Paginasi {{ $resourceLabel }}" class="mt-3 flex flex-wrap items-center gap-2 text-sm">
        @if ($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="admin-action">Sebelumnya</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span aria-hidden="true" class="admin-pagination-ellipsis px-2">{{ $element }}</span>
            @else
                @foreach ($element as $page => $url)
                    @if ($page === $paginator->currentPage())
                        <span aria-current="page" aria-label="Halaman {{ $page }}" class="admin-pagination-current inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg font-bold tabular-nums">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="admin-action min-w-11">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="admin-action">Berikutnya</a>
        @endif
    </nav>
@endif
