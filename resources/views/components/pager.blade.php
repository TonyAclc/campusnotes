@props(['paginator', 'label' => 'Pages'])

{{-- Previous / "Page X of Y" / Next. The paginator's URLs already carry the current filters (withQueryString). --}}
@if ($paginator->hasPages())
    <nav {{ $attributes->merge(['class' => 'pager']) }} aria-label="{{ $label }}">
        @if ($paginator->onFirstPage())
            <span class="btn btn--secondary btn--sm" aria-disabled="true">Previous</span>
        @else
            <x-button :href="$paginator->previousPageUrl()" variant="secondary" size="sm" icon="arrow-left" rel="prev">Previous</x-button>
        @endif

        <span class="pager__page" aria-current="page">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <x-button :href="$paginator->nextPageUrl()" variant="secondary" size="sm" icon-end="arrow-right" rel="next">Next</x-button>
        @else
            <span class="btn btn--secondary btn--sm" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
