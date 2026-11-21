@if ($paginator->hasPages())
    <nav class="brand-pager" role="navigation" aria-label="Pagination">
        <p class="brand-pager-info">
            <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong>
            / মোট <strong>{{ $paginator->total() }}</strong>
        </p>

        <ul class="brand-pager-list">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <li class="disabled" aria-disabled="true">
                    <span class="pg-btn"><i class="fa-solid fa-chevron-left"></i></span>
                </li>
            @else
                <li>
                    <a class="pg-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="আগের পাতা">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                </li>
            @endif

            {{-- Page numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="dots"><span class="pg-btn">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="active" aria-current="page"><span class="pg-btn">{{ $page }}</span></li>
                        @else
                            <li><a class="pg-btn" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a class="pg-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="পরের পাতা">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                </li>
            @else
                <li class="disabled" aria-disabled="true">
                    <span class="pg-btn"><i class="fa-solid fa-chevron-right"></i></span>
                </li>
            @endif
        </ul>
    </nav>
@endif
