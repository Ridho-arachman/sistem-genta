@extends('layouts.base', ['pageTitle' => $pageTitle ?? 'Admin Panel', 'bodyClass' => 'bg-background text-text'])

@php
    $navBase = 'group relative flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-[13px] transition-colors duration-150';
    $navIdle = 'font-medium text-text-muted hover:bg-surface-hover hover:text-secondary';
    $navActive = 'bg-primary/10 font-semibold text-primary';
    $navSection = 'menu-title';

    $user = auth()->user();
    $isApp = str_contains(request()->header('User-Agent'), 'GentaCapacitor')
        || request()->cookie('capacitor_app') === '1';
    $brandSubText = match (true) {
        $isApp && $user->isKepalaDapur() => 'KEPALA DAPUR',
        default => 'ADMIN PANEL',
    };
    // Menu per peran dibaca dari config/navigation.php.
    $menuItems = match (true) {
        $user->isAdmin() => config('navigation.admin'),
        $user->isKepalaDapur() => config('navigation.kepala_dapur'),
        default => [],
    };

    // Route "Data Dapur" kepala dapur menyesuaikan dapur yang ditugaskan ke user.
    if ($user->isKepalaDapur()) {
        foreach ($menuItems as $i => $item) {
            if ($item['match'] === 'kepala-dapur.dapurs*') {
                $menuItems[$i]['route'] = $user->dapur_id ? 'kepala-dapur.dapurs.show' : 'kepala-dapur.dapurs.index';
                $menuItems[$i]['params'] = $user->dapur_id ? ['dapur' => $user->dapur_id] : [];
            }
        }
    }

    $profileRoute = match (true) {
        $user->isAdmin() => config('navigation.profile_routes.admin'),
        $user->isKepalaDapur() => config('navigation.profile_routes.kepala_dapur'),
        default => null,
    };
    $systemItems = match (true) {
        $user->isAdmin() => config('navigation.system_items.admin'),
        $user->isKepalaDapur() => config('navigation.system_items.kepala_dapur'),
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
<div class="flex overflow-y-hidden items-start min-h-screen" x-data="{}" x-init="const bodyUpdate = () => { if (window.innerWidth < 1024) { document.body.style.overflow = $store.ui.sidebarOpen ? 'hidden' : ''; } }; Alpine.effect(bodyUpdate); window.addEventListener('resize', bodyUpdate); bodyUpdate();">
@if (!$isApp)
    <aside
        id="sidebar"
        x-data
        :class="$store.ui.sidebarOpen ? 'translate-x-0' : 'lg:translate-x-0'"
        class="menu w-[230px] fixed top-[72px] left-0 bottom-0 z-999 flex-shrink-0 bg-base-100 border-r border-border p-[22px_14px] overflow-y-auto transition-transform translate-x-full lg:translate-x-0 shadow-[4px_0_20px_rgb(0_0_0_/_0.1)]"
        @click.outside="$store.ui.close(); document.body.style.overflow = ''">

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
                            <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-primary"></span>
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
                                <a href="{{ route($child['route']) }}" @click="$store.ui.close()"
                                   class="text-[12px] px-4 py-1.5 block {{ $childActive ? 'text-secondary bg-surface-hover' : 'text-text-muted hover:text-secondary' }}"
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
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}" @click="$store.ui.close()"
                       class="{{ $navBase }} {{ $isActive ? $navActive : $navIdle }}"
                       @if($isActive) aria-current="page" @endif>
                        @if($isActive)
                            <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-primary"></span>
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
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}" @click="$store.ui.close()"
                       class="{{ $navBase }} {{ $isActive ? $navActive : $navIdle }}"
                       @if($isActive) aria-current="page" @endif>
                        @if($isActive)
                            <span class="absolute left-0 top-1/2 h-5 w-[3px] -translate-y-1/2 rounded-full bg-primary"></span>
                        @endif
                        <x-heroicon :name="$item['icon']" class="h-5 w-5 shrink-0" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        @endif

    </aside>
    <div x-show="$store.ui.sidebarOpen" x-cloak
         class="fixed inset-0 z-[998] bg-black/40 backdrop-blur-sm lg:hidden"
         @click="$store.ui.close(); document.body.style.overflow = ''"></div>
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
        <a href="{{ route($item['route'], $item['params'] ?? []) }}" @click="$store.ui.close()"
           class="{{ $isActive ? 'dock-active text-primary' : 'text-text-muted' }}"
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
        <div class="modal-box max-w-md max-h-[90vh] overflow-y-auto relative border border-border rounded-[14px] bg-base-100 shadow-lg"
             x-show="show"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95">
            <div class="flex items-center justify-between gap-3 mb-4 relative z-10">
                <div class="w-10 h-10 rounded-full bg-primary/10 grid place-items-center">
                    <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </div>
                <h3 class="text-lg font-semibold text-secondary">Pengaturan Profil</h3>
                <button type="button" class="absolute right-2 top-2 w-7 h-7 rounded-lg text-text-muted hover:bg-surface hover:text-secondary" x-on:click="show = false" aria-label="Tutup">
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
