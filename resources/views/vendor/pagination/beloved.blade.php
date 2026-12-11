@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Pagination">
        <span class="pager-info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
 
        <div class="pager-links">
            @if ($paginator->onFirstPage())
                <span class="pager-btn is-disabled">Sebelumnya</span>
            @else
                <a class="pager-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>
            @endif
 
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pager-btn is-disabled">{{ $element }}</span>
                @endif
 
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pager-btn is-active">{{ $page }}</span>
                        @else
                            <a class="pager-btn" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
 
            @if ($paginator->hasMorePages())
                <a class="pager-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>
            @else
                <span class="pager-btn is-disabled">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
