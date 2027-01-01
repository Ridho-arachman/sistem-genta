@props(['paginator', 'label' => 'data'])

@if ($paginator->total() > 0)
<div class="px-4 py-4 border-t border-border flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between gap-2">
    <span class="text-[11px] text-text-muted shrink-0 whitespace-nowrap">
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $label }}
    </span>
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center gap-1 shrink-0 whitespace-nowrap">
        <a href="{{ $paginator->previousPageUrl() ?? '#' }}"
           class="px-2 py-1 border border-border rounded hover:bg-surface shrink-0 whitespace-nowrap {{ $paginator->onFirstPage() ? 'opacity-50 pointer-events-none cursor-not-allowed' : '' }}">
            Sebelumnya
        </a>
        <span class="text-[11px] text-text-muted shrink-0 whitespace-nowrap">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        <a href="{{ $paginator->nextPageUrl() ?? '#' }}"
           class="px-2 py-1 border border-border rounded hover:bg-surface shrink-0 whitespace-nowrap {{ $paginator->hasMorePages() ? '' : 'opacity-50 pointer-events-none cursor-not-allowed' }}">
            Berikutnya
        </a>
    </div>
</div>
@endif
