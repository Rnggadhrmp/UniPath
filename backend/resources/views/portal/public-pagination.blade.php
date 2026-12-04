@if ($paginator?->hasPages())
    <nav class="event-pagination" aria-label="{{ $label }}">
        @if ($paginator->previousPageUrl())
            <a class="event-action" href="{{ $paginator->previousPageUrl() }}" rel="prev"><span aria-hidden="true">←</span> Sebelumnya</a>
        @endif
        <span>Halaman {{ $paginator->currentPage() }}</span>
        @if ($paginator->nextPageUrl())
            <a class="event-action" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya <span aria-hidden="true">→</span></a>
        @endif
    </nav>
@endif
