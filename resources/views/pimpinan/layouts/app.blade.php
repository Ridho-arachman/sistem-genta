@extends('layouts.base', ['pageTitle' => $pageTitle ?? 'Pimpinan Panel', 'bodyClass' => 'bg-background text-text'])

@php
    $navBase = 'group relative flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-[13px] transition-colors duration-150';
    $navIdle = 'font-medium text-text-muted hover:bg-surface-hover hover:text-secondary';
    $navActive = 'bg-primary/10 font-semibold text-primary';
    $navSection = 'menu-title';

    $isApp = str_contains(request()->header('User-Agent'), 'GentaCapacitor')
        || request()->cookie('capacitor_app') === '1';

    // Menu pimpinan dibaca dari config/navigation.php.
    $menuItems = config('navigation.pimpinan');
@endphp

@section('header')
<div>
    <x-navbar-web
        :profile-route="null"
        :profile-modal="false"
        :show-hamburger="!$isApp"
        :show-mode-badge="false"
        brand-logo="logo.png"
        :brand-alt="settings('app_name_desktop') ?? 'GENTA Pangan Banten'"
        :brand-text="strtoupper(settings('app_name_desktop') ?? 'GENTA')"
        brand-sub-text="PIMPINAN" />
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
        class="menu w-[230px] fixed top-[72px] left-0 bottom-0 z-999 flex-shrink-0 bg-base-100 border-r border-border p-[22px_14px] overflow-y-auto transition-transform max-[900px]:shadow-[4px_0_20px_rgb(0_0_0_/_0.1)] min-[901px]:translate-x-0"
        @click.outside="$store.ui.close()">

        <ul class="gap-0.5">
            <li class="{{ $navSection }}">Menu Utama</li>
            @foreach ($menuItems as $item)
                @php $isActive = request()->routeIs($item['match']); @endphp
                <li>
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}"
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

    </aside>
@endif

    <main @class(['flex-1 min-w-0 pt-[64px] px-[28px] pb-0', $isApp ? 'pb-24' : 'pb-0', 'lg:ml-0' => $isApp, 'lg:ml-[230px]' => ! $isApp]) id="view">
        @yield('page_content')
    </main>
</div>
</div>

@if ($isApp)
<nav class="dock dock-sm fixed bottom-0 left-0 right-0 z-40 bg-base-100 shadow-[0_-2px_10px_rgba(0,0,0,0.05)]">
    @foreach ($menuItems as $item)
        @php $isActive = request()->routeIs($item['match']); @endphp
        <a href="{{ route($item['route'], $item['params'] ?? []) }}"
           class="{{ $isActive ? 'dock-active text-primary' : 'text-text-muted' }}"
           data-page="{{ str_replace('.', '-', $item['route']) }}">
            <x-heroicon :name="$item['icon']" class="w-5 h-5 shrink-0" />
            <span class="dock-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>
@endif

@endsection
