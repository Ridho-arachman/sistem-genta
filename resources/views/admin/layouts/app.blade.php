@extends('layouts.base', ['pageTitle' => $pageTitle ?? 'Admin Panel', 'bodyClass' => 'bg-[var(--color-background)] text-[var(--color-text)]'])

@php
    $navBase = 'group relative flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-[13px] transition-colors duration-150';
    $navIdle = 'font-medium text-[var(--color-text-muted)] hover:bg-[var(--color-surface-hover)] hover:text-[var(--color-secondary)]';
    $navActive = 'bg-[var(--color-primary)]/10 font-semibold text-[var(--color-primary)]';
    $navSection = 'menu-title';

    $user = auth()->user();
    $isApp = str_contains(request()->header('User-Agent'), 'GentaCapacitor')
        || request()->cookie('capacitor_app') === '1';
    $brandSubText = match (true) {
        $isApp && $user->isKepalaDapur() => 'KEPALA DAPUR',
        $user->isPimpinan() => 'PIMPINAN',
        default => 'ADMIN PANEL',
    };
    $adminMenuItems = [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'squares-2x2', 'match' => 'admin.dashboard'],
        ['label' => 'Data Dapur', 'route' => 'admin.dapurs.index', 'icon' => 'home', 'match' => 'admin.dapurs*'],
        [
            'label' => 'Monitoring CCTV',
            'icon' => 'video',
            'match' => ['admin.cctvs.*', 'admin.cctv-anomalies.*'],
            'children' => [
                ['label' => 'Daftar CCTV', 'route' => 'admin.cctvs.index', 'icon' => 'video', 'match' => 'admin.cctvs.index'],
                ['label' => 'Laporan Anomali CCTV', 'route' => 'admin.cctv-anomalies.index', 'icon' => 'alert-circle', 'match' => 'admin.cctv-anomalies*'],
            ],
        ],
        ['label' => 'Laporan Pengawasan', 'route' => 'admin.laporan.index', 'icon' => 'document-text', 'match' => 'admin.laporan*'],
        ['label' => 'Manajemen Pengguna', 'route' => 'admin.users', 'icon' => 'users', 'match' => 'admin.users*'],
    ];
    $pimpinanMenuItems = [
        ['label' => 'Dashboard', 'route' => 'pimpinan.dashboard', 'icon' => 'squares-2x2', 'match' => 'pimpinan.dashboard'],
        ['label' => 'Data Dapur', 'route' => 'pimpinan.dapurs.index', 'icon' => 'home', 'match' => 'pimpinan.dapurs*'],
        ['label' => 'Monitoring CCTV', 'route' => 'pimpinan.cctvs.index', 'icon' => 'video', 'match' => ['pimpinan.cctvs.*', 'pimpinan.cctv-anomalies.*']],
        ['label' => 'Laporan Anomali CCTV', 'route' => 'pimpinan.cctv-anomalies.index', 'icon' => 'alert-circle', 'match' => 'pimpinan.cctv-anomalies*'],
        ['label' => 'Inspeksi', 'route' => 'pimpinan.inspeksi.index', 'icon' => 'document-text', 'match' => 'pimpinan.inspeksi*'],
        ['label' => 'Laporan Pengawasan', 'route' => 'pimpinan.laporan.index', 'icon' => 'clipboard', 'match' => 'pimpinan.laporan*'],
    ];
    $kepalaDapurMenuItems = [
        ['label' => 'Dashboard', 'route' => 'kepala-dapur.dashboard', 'icon' => 'squares-2x2', 'match' => 'kepala-dapur.dashboard'],
        ['label' => 'Data Dapur', 'route' => $user->dapur_id ? 'kepala-dapur.dapurs.show' : 'kepala-dapur.dapurs.index', 'icon' => 'home', 'params' => $user->dapur_id ? ['dapur' => $user->dapur_id] : [], 'match' => 'kepala-dapur.dapurs*'],
        ['label' => 'Monitoring CCTV', 'route' => 'kepala-dapur.cctvs.index', 'icon' => 'video', 'match' => 'kepala-dapur.cctvs*'],
    ];
    $menuItems = match (true) {
        $user->isAdmin() => $adminMenuItems,
        $user->isPimpinan() => $pimpinanMenuItems,
        $user->isKepalaDapur() => $kepalaDapurMenuItems,
        default => [],
    };
    $profileRoute = match (true) {
        $user->isAdmin() => 'admin.settings.profile',
        $user->isKepalaDapur() => 'kepala-dapur.settings',
        default => null,
    };
    $systemItems = match (true) {
        $user->isAdmin() => [['label' => 'Pengaturan', 'route' => 'admin.settings', 'icon' => 'cog', 'match' => 'admin.settings']],
        $user->isKepalaDapur() => [['label' => 'Pengaturan', 'route' => 'kepala-dapur.settings', 'icon' => 'cog', 'match' => 'kepala-dapur.settings']],
        default => [],
    };
@endphp

@section('header')
<div>
    <x-navbar-web
        :profile-route="$profileRoute"
        :profile-modal="$user->isAdmin()"
        :show-hamburger="!$isApp"
        :show-mode-badge="false"
        brand-logo="logo.png"
        :brand-alt="settings('app_name_desktop') ?? 'GENTA Pangan Banten'"
        :brand-text="strtoupper(settings('app_name_desktop') ?? 'GENTA')"
        :brand-sub-text="$brandSubText" />
</div>
@endsection

@section('content')
<div>
<div class="flex overflow-y-hidden items-start min-h-screen">
@if (!$isApp)
    <aside
        id="sidebar"
        x-data
        :class="$store.ui.sidebarOpen ? 'max-[900px]:translate-x-0' : 'max-[900px]:-translate-x-full'"
        class="menu w-[230px] fixed top-[72px] left-0 bottom-0 z-999 flex-shrink-0 bg-base-100 border-r border-[var(--color-border)] p-[22px_14px] overflow-y-auto transition-transform max-[900px]:shadow-[4px_0_20px_rgb(0_0_0_/_0.1)] min-[901px]:translate-x-0"
        @click.outside="$store.ui.close()">

        <ul class="gap-0.5">
            <li class="{{ $navSection }}">Menu Utama</li>
            @foreach ($menuItems as $item)
                @php 
                    $isActive = request()->routeIs($item['match']);
                    $hasChildren = isset($item['children']) && is_array($item['children']);
                    $childActive = $hasChildren ? collect($item['children'])->contains(fn($c) => request()->routeIs($c['match'])) : false;
                @endphp
                
                @if($hasChildren)
                <li x-data="{ open: <?php echo $childActive ? 'true' : 'false'; ?> }">
                    <div @click="open = !open"
                         class="{{ $navBase }} {{ ($isActive || $childActive) ? $navActive : $navIdle }} flex items-center justify-between cursor-pointer"
                         @if($isActive || $childActive) aria-current="page" @endif>
                        @if($isActive || $childActive)
                            <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-[var(--color-primary)]"></span>
                        @endif
                        <x-heroicon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                        <x-heroicon name="chevron-down" class="h-4 w-4 shrink-0 transition-transform duration-200 {{ $childActive ? 'rotate-180' : '' }}" />
                    </div>
                    <ul x-show="open"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-[-2px]"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 translate-y-[-2px]"
                        class="ml-4 mt-1 space-y-0.5">
                        @foreach($item['children'] as $child)
                            @php $childActive = request()->routeIs($child['match']); @endphp
                            <li>
                                <a href="{{ route($child['route']) }}"
                                   class="text-[12px] px-4 py-1.5 block {{ $childActive ? 'text-[var(--color-secondary)] bg-[var(--color-surface-hover)]' : 'text-[var(--color-text-muted)] hover:text-[var(--color-secondary)]' }}"
                                   @if($childActive) aria-current="page" @endif>
                                    <x-heroicon :name="$child['icon']" class="h-4 w-4 shrink-0 mr-2" />
                                    <span>{{ $child['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
                @else
                <li>
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                       class="{{ $navBase }} {{ $isActive ? $navActive : $navIdle }}"
                       @if($isActive) aria-current="page" @endif>
                        @if($isActive)
                            <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-[var(--color-primary)]"></span>
                        @endif
                        <x-heroicon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
                @endif
            @endforeach
        </ul>

        @if ($systemItems !== [])
        <ul class="gap-0.5 mt-5">
            <li class="{{ $navSection }}">Sistem</li>
            @foreach ($systemItems as $item)
                @php $isActive = request()->routeIs($item['match']); @endphp
                <li>
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                       class="{{ $navBase }} {{ $isActive ? $navActive : $navIdle }}"
                       @if($isActive) aria-current="page" @endif>
                        @if($isActive)
                            <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-[var(--color-primary)]"></span>
                        @endif
                        <x-heroicon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        @endif

    </aside>
@endif

    <main @class(['flex-1 min-w-0 pt-[64px] px-[28px] pb-0', $isApp ? 'pb-24' : 'pb-0', 'lg:ml-0' => $isApp, 'lg:ml-[230px]' => ! $isApp]) id="view">
        @yield('page_content')
    </main>
</div>
</div>

@if ($isApp)
<nav class="dock dock-sm fixed bottom-0 left-0 right-0 z-40 bg-base-100 shadow-[0_-2px_10px_rgba(0,0,0,0.05)]">
    @if ($user->isKepalaDapur())
        @php $appItems = [
            ['label' => 'Beranda', 'route' => 'kepala-dapur.dashboard', 'icon' => 'squares-2x2', 'match' => 'kepala-dapur.dashboard'],
            ['label' => 'Monitoring CCTV', 'route' => 'kepala-dapur.cctvs.index', 'icon' => 'video', 'match' => 'kepala-dapur.cctvs*'],
            ['label' => 'Dapur', 'route' => $user->dapur_id ? 'kepala-dapur.dapurs.show' : 'kepala-dapur.dapurs.index', 'icon' => 'home', 'params' => $user->dapur_id ? ['dapur' => $user->dapur_id] : [], 'match' => 'kepala-dapur.dapurs*'],
            ['label' => 'Profil', 'route' => 'kepala-dapur.settings', 'icon' => 'user', 'match' => 'kepala-dapur.settings'],
        ]; @endphp
    @else
        @php $appItems = array_merge($menuItems, $systemItems); @endphp
    @endif
    @foreach ($appItems as $item)
        @php $isActive = request()->routeIs($item['match']); @endphp
        <a href="{{ route($item['route'], $item['params'] ?? []) }}"
           class="{{ $isActive ? 'dock-active text-primary' : 'text-[var(--color-text-muted)]' }}"
           data-page="{{ str_replace('.', '-', $item['route']) }}">
            <x-heroicon :name="$item['icon']" class="w-5 h-5 shrink-0" />
            <span class="dock-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
@endif

@if($user->isAdmin() && !request()->routeIs('admin.settings.profile'))
    <div x-data="{ show: false }"
         x-on:open-profile-modal.window="show = true"
         x-on:close-profile-modal.window="show = false"
         x-show="show"
         x-cloak
         class="modal z-[1001]"
         :class="show ? 'modal-open' : ''"
         @keydown.escape.window="show = false"
         @click.outside="show = false">
        <div class="modal-box max-w-md max-h-[90vh] overflow-y-auto relative border border-[var(--color-border)] rounded-[14px] bg-base-100 shadow-lg"
             x-show="show"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            <div class="flex items-center justify-between gap-3 mb-4 relative z-10">
                <div class="w-10 h-10 rounded-full bg-[var(--color-primary)]/10 grid place-items-center">
                    <svg class="w-5 h-5 text-[var(--color-primary)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </div>
                <h3 class="text-lg font-semibold text-[var(--color-secondary)]">Pengaturan Profil</h3>
                <button type="button" class="absolute right-2 top-2 w-7 h-7 rounded-lg text-[var(--color-text-muted)] hover:bg-[var(--color-surface)] hover:text-[var(--color-secondary)]" x-on:click="show = false" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="py-5">
                @include('admin.settings.profile-form', ['user' => $user, 'modal' => true])
            </div>
        </div>
    </div>
@endif

@endsection
