@if ($paginator->hasPages())
    <nav class="u-pager" role="navigation" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="u-pg dis"><i class="fa-solid fa-chevron-left" style="font-size:11px"></i></span>
        @else
            <a class="u-pg" href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="fa-solid fa-chevron-left" style="font-size:11px"></i></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="u-pg dis">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="u-pg on" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="u-pg" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a class="u-pg" href="{{ $paginator->nextPageUrl() }}" rel="next"><i class="fa-solid fa-chevron-right" style="font-size:11px"></i></a>
        @else
            <span class="u-pg dis"><i class="fa-solid fa-chevron-right" style="font-size:11px"></i></span>
        @endif
    </nav>
@endif
