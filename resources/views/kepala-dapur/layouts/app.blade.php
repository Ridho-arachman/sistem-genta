@extends('layouts.base', ['pageTitle' => $pageTitle ?? 'Kepala Dapur', 'bodyClass' => 'bg-[var(--color-background)] text-[var(--color-text)]'])

@section('header')
@if (str_contains(request()->header('User-Agent'), 'GentaCapacitor') || request()->cookie('capacitor_app') === '1')
    <x-navbar-app
        :profile-route="'kepala-dapur.settings'"
        brand-logo="icons/icon-512.png"
        brand-alt="Genta Logo"
        brand-text="GENTA"
        brand-sub-text="KEPALA DAPUR" />
@else
    <x-navbar-web
        :profile-route="'kepala-dapur.settings'"
        :show-hamburger="false"
        :show-mode-badge="true"
        topbar-class="h-18 bg-[var(--color-primary)] text-white flex items-center justify-between px-4 sm:px-6 lg:px-8 gap-4"
        brand-logo="icons/icon-512.png"
        brand-alt="Genta Logo"
        brand-text="GENTA"
        brand-sub-text="KEPALA DAPUR" />
@endif
@endsection

@section('content')
<main class="flex-1 pt-24 sm:pt-28 pb-20 px-4 sm:px-6 lg:px-8 min-w-0">
    @yield('page_content')
</main>

<!-- Bottom Navigation (mobile only) -->
<nav class="dock dock-sm fixed bottom-0 left-0 right-0 z-40 bg-base-100 shadow-[0_-2px_10px_rgba(0,0,0,0.05)]">
    <a href="{{ route('kepala-dapur.dashboard') }}" class="{{ request()->routeIs('kepala-dapur.dashboard') ? 'dock-active text-primary' : 'text-[var(--color-text-muted)]' }}" data-page="home">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span class="dock-label">Beranda</span>
    </a>
    <a href="{{ route('kepala-dapur.cctvs.index') }}" class="{{ request()->routeIs('kepala-dapur.cctvs*') ? 'dock-active text-primary' : 'text-[var(--color-text-muted)]' }}" data-page="cctv">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span class="dock-label">CCTV</span>
    </a>
    <a href="{{ route('kepala-dapur.dapurs.index') }}" class="{{ request()->routeIs('kepala-dapur.dapurs*') ? 'dock-active text-primary' : 'text-[var(--color-text-muted)]' }}" data-page="dapur">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 19a2 2 0 01-2-2V7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2z"/><path d="M12 13v8"/><path d="M12 13h.01"/></svg>
        <span class="dock-label">Dapur</span>
    </a>
    <a href="{{ route('kepala-dapur.settings') }}" class="{{ request()->routeIs('kepala-dapur.settings') ? 'dock-active text-primary' : 'text-[var(--color-text-muted)]' }}" data-page="profile">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        <span class="dock-label">Profil</span>
    </a>
</nav>
@endsection
