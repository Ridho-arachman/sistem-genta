@props(['paginator', 'label' => 'data'])

@if ($paginator->total() > 0)
<div class="px-4 py-4 border-t border-[var(--color-border)] flex items-center justify-between gap-2">
    <span class="text-[11px] text-[var(--color-text-muted)]">
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} {{ $label }}
    </span>
    <div class="flex items-center gap-1">
        <a href="{{ $paginator->previousPageUrl() ?? '#' }}"
           class="px-2 py-1 border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] {{ $paginator->onFirstPage() ? 'opacity-50 pointer-events-none cursor-not-allowed' : '' }}">
            Sebelumnya
        </a>
        <span class="text-[11px] text-[var(--color-text-muted)]">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        <a href="{{ $paginator->nextPageUrl() ?? '#' }}"
           class="px-2 py-1 border border-[var(--color-border)] rounded hover:bg-[var(--color-surface)] {{ $paginator->hasMorePages() ? '' : 'opacity-50 pointer-events-none cursor-not-allowed' }}">
            Berikutnya
        </a>
    </div>
</div>
@endif
