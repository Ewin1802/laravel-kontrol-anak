@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Navigasi halaman">
        @if ($paginator->onFirstPage())
            <span class="page-btn disabled" aria-disabled="true">‹ Sebelumnya</span>
        @else
            <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Sebelumnya</a>
        @endif

        <span class="page-info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} · {{ number_format($paginator->total()) }} data</span>

        @if ($paginator->hasMorePages())
            <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya ›</a>
        @else
            <span class="page-btn disabled" aria-disabled="true">Berikutnya ›</span>
        @endif
    </nav>
@endif
