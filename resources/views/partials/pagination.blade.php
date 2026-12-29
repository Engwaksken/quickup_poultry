@if($paginator->hasPages())
<nav class="pagination" aria-label="Pages">
    <span class="pagination-info">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
    @unless($paginator->onFirstPage())
        <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
    @endunless
    @foreach($elements as $element)
        @if(is_string($element))<span class="pagination-info">{{ $element }}</span>@endif
        @if(is_array($element))
            @foreach($element as $page => $url)
                @if($page == $paginator->currentPage())
                    <span class="page-link current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach
        @endif
    @endforeach
    @if($paginator->hasMorePages())
        <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
    @endif
</nav>
@endif
