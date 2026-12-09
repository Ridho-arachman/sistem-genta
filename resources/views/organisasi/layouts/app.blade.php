@extends('layouts.base', ['pageTitle' => $pageTitle ?? 'Organisasi', 'bodyClass' => 'bg-[var(--color-background)] text-[var(--color-text)]'])

@php
    $navBase = 'group relative flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-[13px] transition-colors duration-150';
    $navIdle = 'font-medium text-[var(--color-text-muted)] hover:bg-[var(--color-surface-hover)] hover:text-[var(--color-secondary)]';
    $navActive = 'bg-[var(--color-primary)]/10 font-semibold text-[var(--color-primary)]';
    $navSection = 'menu-title';

    $user = auth()->user();
    $menuItems = [
        ['label' => 'Dashboard', 'route' => 'organisasi.unit.index', 'icon' => 'layout-tree', 'match' => 'organisasi.unit.index'],
        ['label' => 'Struktur Organisasi', 'route' => 'organisasi.unit.index', 'icon' => 'sitemap', 'match' => 'organisasi.unit*'],
        ['label' => 'Program Pembinaan', 'route' => 'organisasi.program.index', 'icon' => 'document-text', 'match' => 'organisasi.program*'],
    ];
@endphp

@section('sidebar')
    <nav class="menu bg-transparent px-3 py-4">
        @foreach ($menuItems as $item)
            @php
                $isActive = request()->routeIs($item['match']);
                $navClass = $navBase.' '.($isActive ? $navActive : $navIdle);
            @endphp
            <a href="{{ route($item['route']) }}" class="{{ $navClass }}">
                <svg class="h-5 w-5 shrink-0 text-current" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    @php
                        $iconMap = [
                            'layout-tree' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                            'sitemap' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                            'document-text' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                        ];
                        echo $iconMap[$item['icon']] ?? $iconMap['layout-tree'];
                    @endphp
                </svg>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endsection

@section('page_content')
    @yield('content')
@endsection
