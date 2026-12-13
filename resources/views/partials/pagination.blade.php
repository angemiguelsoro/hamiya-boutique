@if ($paginator->hasPages())
<nav class="pager">
    @if ($paginator->onFirstPage())
        <span class="off"><x-icon name="chevron-left"/></span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}"><x-icon name="chevron-left"/></a>
    @endif
    @foreach ($elements as $element)
        @if (is_string($element))<span class="off">{{ $element }}</span>@endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())<span class="on">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
        @endif
    @endforeach
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}"><x-icon name="chevron-right"/></a>
    @else
        <span class="off"><x-icon name="chevron-right"/></span>
    @endif
</nav>
@endif
