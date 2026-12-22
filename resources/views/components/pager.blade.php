{{-- "← Previous · Page 2 of 5 · Next →" under a paginated list. Shows nothing when everything fits on one page. --}}
@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="row between" aria-label="Pages" {{ $attributes }}>
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.5">← Previous</span>
        @else
            <a class="btn btn-outline btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Previous</a>
        @endif

        <span class="muted small">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="btn btn-outline btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Next →</a>
        @else
            <span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.5">Next →</span>
        @endif
    </nav>
@endif
