@if ($paginator->hasPages())
    <nav class="catalog-pagination" role="navigation" aria-label="Pagination Navigation">
        <p class="pagination-summary">
            Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} results
        </p>
        <ul class="pagination-list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="pagination-link pagination-disabled" aria-disabled="true" aria-label="Previous page">&lsaquo;</span>
                @else
                    <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">&lsaquo;</a>
                @endif
            </li>

            @foreach (range(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page)
                <li>
                    @if ($page == $paginator->currentPage())
                        <span class="pagination-link pagination-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination-link" href="{{ $paginator->url($page) }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">&rsaquo;</a>
                @else
                    <span class="pagination-link pagination-disabled" aria-disabled="true" aria-label="Next page">&rsaquo;</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
