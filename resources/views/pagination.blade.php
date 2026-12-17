@if ($paginator->hasPages())
    <nav class="ebom-pagination">
        @if ($paginator->onFirstPage())
            <span class="ebom-page-btn is-disabled">上一页</span>
        @else
            <a class="ebom-page-btn" href="{{ $paginator->previousPageUrl() }}">上一页</a>
        @endif

        <span class="ebom-page-info">第 {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }} 页 · 共 {{ number_format($paginator->total()) }} 条</span>

        @if ($paginator->hasMorePages())
            <a class="ebom-page-btn" href="{{ $paginator->nextPageUrl() }}">下一页</a>
        @else
            <span class="ebom-page-btn is-disabled">下一页</span>
        @endif
    </nav>
@endif