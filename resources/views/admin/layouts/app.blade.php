@extends('layouts.base', ['pageTitle' => $pageTitle ?? 'Portal', 'bodyClass' => 'bg-[var(--color-background)] text-[var(--color-text)]', 'mainClass' => 'p-0'])

@php
    use Illuminate\Support\Facades\Gate;

    $user = auth()->user();
    $isApp = str_contains(request()->header('User-Agent'), 'GentaCapacitor')
        || request()->cookie('capacitor_app') === '1';
    $brandSubText = match (true) {
        $isApp && $user->isKepalaDapur() => 'KEPALA DAPUR',
        $user->isPimpinan() => 'PIMPINAN',
        default => 'PORTAL',
    };
    $portalItem = ['label' => 'Portal', 'route' => 'portal', 'icon' => 'squares-2x2', 'match' => 'portal'];
    $adminMenuItems = [
        $portalItem,
        ['label' => 'Data Dapur', 'route' => 'admin.dapurs.index', 'icon' => 'home', 'match' => 'admin.dapurs*', 'permission' => 'module.dapur'],
        [
            'label' => 'Monitoring CCTV',
            'icon' => 'video',
            'match' => ['admin.cctvs.*', 'admin.cctv-anomalies.*'],
            'children' => [
                ['label' => 'Daftar CCTV', 'route' => 'admin.cctvs.index', 'icon' => 'video', 'match' => 'admin.cctvs.index', 'permission' => 'module.cctv'],
                ['label' => 'Laporan Anomali CCTV', 'route' => 'admin.cctv-anomalies.index', 'icon' => 'warning', 'match' => 'admin.cctv-anomalies*', 'permission' => 'module.cctv_anomalies'],
            ],
        ],
        ['label' => 'Laporan Pengawasan', 'route' => 'admin.laporan.index', 'icon' => 'document-text', 'match' => 'admin.laporan*', 'permission' => 'module.reports'],
        ['label' => 'Manajemen Pengguna', 'route' => 'admin.users', 'icon' => 'users', 'match' => 'admin.users*', 'permission' => 'module.users'],
    ];
    $pimpinanMenuItems = [
        $portalItem,
        ['label' => 'Data Dapur', 'route' => 'pimpinan.dapurs.index', 'icon' => 'home', 'match' => 'pimpinan.dapurs*', 'permission' => 'module.dapur'],
        ['label' => 'Monitoring CCTV', 'route' => 'pimpinan.cctvs.index', 'icon' => 'video', 'match' => ['pimpinan.cctvs.*'], 'permission' => 'module.cctv'],
        ['label' => 'Laporan Anomali CCTV', 'route' => 'pimpinan.cctv-anomalies.index', 'icon' => 'warning', 'match' => 'pimpinan.cctv-anomalies*', 'permission' => 'module.cctv_anomalies'],
        ['label' => 'Inspeksi', 'route' => 'pimpinan.inspeksi.index', 'icon' => 'document-text', 'match' => 'pimpinan.inspeksi*', 'permission' => 'module.reports'],
        ['label' => 'Laporan Pengawasan', 'route' => 'pimpinan.laporan.index', 'icon' => 'clipboard', 'match' => 'pimpinan.laporan*', 'permission' => 'module.reports'],
    ];
    $kepalaDapurMenuItems = [
        ['label' => 'Dashboard', 'route' => 'kepala-dapur.dashboard', 'icon' => 'squares-2x2', 'match' => 'kepala-dapur.dashboard'],
        ['label' => 'Data Dapur', 'route' => $user->dapur_id ? 'kepala-dapur.dapurs.show' : 'kepala-dapur.dapurs.index', 'icon' => 'home', 'params' => $user->dapur_id ? ['dapur' => $user->dapur_id] : [], 'match' => 'kepala-dapur.dapurs*'],
        ['label' => 'Monitoring CCTV', 'route' => 'kepala-dapur.cctvs.index', 'icon' => 'video', 'match' => 'kepala-dapur.cctvs*'],
    ];
    $mitraMenuItems = [
        $portalItem,
        ['label' => 'Data Dapur', 'route' => 'mitra.dapurs.index', 'icon' => 'home', 'match' => 'mitra.dapurs*', 'permission' => 'module.dapur'],
    ];
    $menuItems = match (true) {
        $user->isAdmin() => $adminMenuItems,
        $user->isPimpinan() => $pimpinanMenuItems,
        $user->isKepalaDapur() => $kepalaDapurMenuItems,
        $user->isMitra() => $mitraMenuItems,
        default => [$portalItem],
    };
    $profileRoute = match (true) {
        $user->isAdmin() => 'admin.settings.profile',
        $user->isKepalaDapur() => 'kepala-dapur.settings',
        default => null,
    };
    $systemItems = match (true) {
        $user->isAdmin() => [['label' => 'Pengaturan', 'route' => 'admin.settings', 'icon' => 'cog', 'match' => 'admin.settings', 'permission' => 'module.settings']],
        $user->isKepalaDapur() => [['label' => 'Pengaturan', 'route' => 'kepala-dapur.settings', 'icon' => 'cog', 'match' => 'kepala-dapur.settings']],
        default => [],
    };

    // Subnav web: item menu yang lolos izin modul (fail-closed: tanpa izin tidak tampil).
    $navItems = [];
    foreach (array_merge($menuItems, $systemItems) as $item) {
        if (isset($item['children']) && is_array($item['children'])) {
            foreach ($item['children'] as $child) {
                if (! isset($child['permission']) || Gate::allows($child['permission'])) {
                    $navItems[] = $child;
                }
            }
        } elseif (! isset($item['permission']) || Gate::allows($item['permission'])) {
            $navItems[] = $item;
        }
    }
@endphp

@section('header')
<x-portal-header
    :profile-route="$profileRoute"
    :profile-modal="$user->isAdmin()"
    brand-logo="logo.png"
    :brand-alt="settings('app_name_desktop') ?? 'GENTA Pangan Banten'"
    :brand-text="strtoupper(settings('app_name_desktop') ?? 'GENTA')"
    :brand-sub-text="$brandSubText" />
@endsection

@section('content')
<div class="pt-[64px] min-h-screen flex flex-col">
    @if (! $isApp)
    <nav aria-label="Navigasi modul" class="sticky top-[64px] z-40 border-b border-[var(--color-border)] bg-[var(--color-background)]/95 backdrop-blur">
        <div class="mx-auto flex w-full max-w-[1400px] items-center gap-1 overflow-x-auto px-4 py-2 sm:px-6">
            @foreach ($navItems as $item)
                @php $isActive = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                   class="flex shrink-0 items-center gap-2 rounded-full px-3.5 py-1.5 text-[13px] transition-colors {{ $isActive ? 'bg-[var(--color-primary)] font-semibold text-white' : 'font-medium text-[var(--color-text-muted)] hover:bg-[var(--color-surface-hover)] hover:text-[var(--color-secondary)]' }}"
                   @if($isActive) aria-current="page" @endif>
                    <x-heroicon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
    @endif

    <main class="mx-auto w-full max-w-[1400px] flex-1 px-4 py-6 sm:px-6 {{ $isApp ? 'pb-24' : '' }}" id="view">
        @yield('page_content')
    </main>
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
</nav>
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
