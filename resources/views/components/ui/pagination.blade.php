@props(['paginator', 'label' => 'data'])

@if ($paginator->total() > 0)
<div class="px-4 py-4 border-t border-border flex items-center justify-between gap-2">
    <span class="text-[11px] text-text-muted">
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $label }}
    </span>
    <div class="flex items-center gap-1">
        <a href="{{ $paginator->previousPageUrl() ?? '#' }}"
           class="pagination-ctrl px-2 py-1 border border-border rounded hover:bg-surface {{ $paginator->onFirstPage() ? 'opacity-50 pointer-events-none cursor-not-allowed' : '' }}">
            Sebelumnya
        </a>
        <span class="text-[11px] text-text-muted">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        <a href="{{ $paginator->nextPageUrl() ?? '#' }}"
           class="pagination-ctrl px-2 py-1 border border-border rounded hover:bg-surface {{ $paginator->hasMorePages() ? '' : 'opacity-50 pointer-events-none cursor-not-allowed' }}">
            Berikutnya
        </a>
    </div>
</div>
@endif
