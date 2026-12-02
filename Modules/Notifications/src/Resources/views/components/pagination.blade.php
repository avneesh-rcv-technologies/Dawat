<nav class="ni-page-nav" aria-label="Notification pages">
    @if($paginator->onFirstPage())
        <button type="button" class="ni-page-button" disabled aria-disabled="true"><span aria-hidden="true">←</span> Previous</button>
    @else
        <a class="ni-page-button" href="{{ $paginator->previousPageUrl() }}" rel="prev"><span aria-hidden="true">←</span> Previous</a>
    @endif
    <span class="ni-page-position" aria-label="Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if($paginator->hasMorePages())
        <a class="ni-page-button" href="{{ $paginator->nextPageUrl() }}" rel="next">Next <span aria-hidden="true">→</span></a>
    @else
        <button type="button" class="ni-page-button" disabled aria-disabled="true">Next <span aria-hidden="true">→</span></button>
    @endif
</nav>
