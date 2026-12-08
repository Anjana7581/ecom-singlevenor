@if ($paginator->hasPages())
  <div class="pagination">
    @if ($paginator->onFirstPage())
      <span class="pg" style="opacity:.4">‹</span>
    @else
      <a href="{{ $paginator->previousPageUrl() }}" class="pg">‹</a>
    @endif

    @foreach ($elements as $element)
      @if (is_string($element))
        <span class="pg">{{ $element }}</span>
      @endif
      @if (is_array($element))
        @foreach ($element as $page => $url)
          <a href="{{ $url }}" class="pg {{ $page == $paginator->currentPage() ? 'is-active' : '' }}">{{ $page }}</a>
        @endforeach
      @endif
    @endforeach

    @if ($paginator->hasMorePages())
      <a href="{{ $paginator->nextPageUrl() }}" class="pg">›</a>
    @else
      <span class="pg" style="opacity:.4">›</span>
    @endif
  </div>
@endif
