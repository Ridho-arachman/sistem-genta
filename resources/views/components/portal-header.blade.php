@props([
    'profileRoute' => null,
    'profileModal' => false,
    'brandLogo' => 'logo.png',
    'brandAlt' => 'GENTA Pangan Banten',
    'brandText' => 'GENTA',
    'brandSubText' => 'PORTAL',
])

@php
    $user = auth()->user();
    $modules = \App\Http\Controllers\PortalController::allowedModules($user);
    $currentModule = collect($modules)->first(fn ($m) => request()->routeIs($m['match']));
    $currentLabel = $currentModule['label'] ?? 'Portal';
    $currentIcon = $currentModule['icon'] ?? 'squares-2x2';
    $portalActive = request()->routeIs('portal');

    $rooms = auth()->user()?->availableRooms() ?? collect();
    $activeRoom = auth()->user()?->activeRoom;
    $roomAdmin = auth()->user()?->isAdmin() ?? false;
    $roomSwitchable = $rooms->count() > 1 || $roomAdmin;

    $_userName = $user->name ?? 'User';
    $_nameParts = array_filter(explode(' ', trim($_userName)));
    $_initials = strtoupper($_nameParts[0][0] ?? 'U');
    if (count($_nameParts) > 1) {
        $_initials .= strtoupper($_nameParts[1][0] ?? '');
    }
@endphp

<header class="fixed top-0 left-0 right-0 z-1000 h-[64px] bg-primary text-primary-content shadow-[0_2px_8px_rgb(0_0_0_/_0.08)] flex items-center gap-3 px-4 sm:px-6" x-data>
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-[13px] bg-white p-2 overflow-hidden shrink-0">
            <img src="{{ asset($brandLogo) }}" alt="{{ $brandAlt }}" class="h-full w-full object-contain">
        </div>
        <div class="hidden text-[12px] font-extrabold tracking-tight sm:block sm:text-base leading-tight">{{ $brandText }} <small class="block text-[9px] sm:text-[11px] font-semibold tracking-wide opacity-75 mt-0">{{ $brandSubText }}</small></div>
    </div>

    @if ($roomSwitchable && $activeRoom)
        <div class="dropdown dropdown-center" :class="{ 'dropdown-open': open }" x-data="{ open: false }">
            <button type="button" class="btn btn-ghost btn-sm gap-2 text-current normal-case px-2 sm:px-3" @click="open = !open" :aria-expanded="open" aria-label="Ganti ruangan aktif">
                <x-heroicon name="building" class="w-5 h-5 shrink-0" />
                <span class="hidden sm:inline font-semibold text-sm max-w-[180px] truncate">Unit: {{ $activeRoom->nama }}</span>
                <span class="sm:hidden inline-flex items-center rounded bg-[var(--color-surface)] px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)] whitespace-nowrap">{{ $activeRoom->kode }}</span>
                <x-heroicon name="chevron-down" class="w-4 h-4 shrink-0 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
            </button>
            <div class="dropdown-content z-[1002] mt-2 w-64 rounded-box border border-[var(--color-border)] bg-base-100 p-2 shadow-lg text-[var(--color-text)]"
                 x-show="open" x-cloak
                 x-transition:enter="transition ease-out duration-100" x-transition:enter-start="transform opacity-0 scale-y-95" x-transition:enter-end="transform opacity-100 scale-y-100"
                 x-transition:leave="transition ease-in duration-75" x-transition:leave-start="transform opacity-100 scale-y-100" x-transition:leave-end="transform opacity-0 scale-y-95"
                 @click.outside="open = false">
                <div class="px-3 pt-1 pb-2 text-[11px] font-semibold uppercase tracking-wide text-[var(--color-text-muted)]">Pindah Ruangan</div>
                @forelse ($rooms as $room)
                    @php $isActiveRoom = $activeRoom && $room->id === $activeRoom->id; @endphp
                    <form action="{{ route('room.switch') }}" method="POST">
                        @csrf
                        <input type="hidden" name="room_id" value="{{ $room->id }}">
                        <button type="submit" @click="open = false"
                               class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-[var(--color-surface)] {{ $isActiveRoom ? 'bg-[var(--color-primary)]/10 font-semibold text-[var(--color-primary)]' : '' }}"
                               @if ($isActiveRoom) aria-current="true" @endif>
                            <x-heroicon name="building" class="w-5 h-5 shrink-0" />
                            <span class="min-w-0 flex-1 truncate text-left">{{ $room->nama }}</span>
                            <span class="inline-flex items-center rounded bg-[var(--color-surface)] px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)]">{{ $room->kode }}</span>
                            @if ($isActiveRoom)
                                <x-heroicon name="check" class="w-4 h-4 shrink-0" />
                            @endif
                        </button>
                    </form>
                @empty
                    <div class="px-3 py-2 text-sm text-[var(--color-text-muted)]">Tidak ada ruangan lain yang dapat diakses.</div>
                @endforelse
                <div class="my-1 border-t border-[var(--color-border)]"></div>
                <a href="{{ route('room.select') }}" @click="open = false"
                   class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold hover:bg-[var(--color-surface)]">
                    <x-heroicon name="squares-2x2" class="w-5 h-5 shrink-0" />
                    <span>Semua Ruangan</span>
                </a>
            </div>
        </div>
    @elseif ($roomSwitchable)
        <a href="{{ route('room.select') }}" class="btn btn-ghost btn-sm gap-2 text-current normal-case px-2 sm:px-3" aria-label="Pilih ruangan aktif">
            <x-heroicon name="building" class="w-5 h-5 shrink-0" />
            <span class="hidden sm:inline font-semibold text-sm">Pilih Unit</span>
            <span class="sm:hidden inline-flex items-center rounded bg-[var(--color-surface)] px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)] whitespace-nowrap">Unit</span>
        </a>
    @elseif ($activeRoom)
        <div class="flex items-center gap-2 px-2 sm:px-3 text-current" aria-label="Ruangan aktif: {{ $activeRoom->nama }}">
            <x-heroicon name="building" class="w-5 h-5 shrink-0" />
            <span class="hidden sm:inline font-semibold text-sm max-w-[180px] truncate">Unit: {{ $activeRoom->nama }}</span>
            <span class="sm:hidden inline-flex items-center rounded bg-[var(--color-surface)] px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)] whitespace-nowrap">{{ $activeRoom->kode }}</span>
        </div>
    @else
        <a href="{{ route('room.select') }}" class="btn btn-ghost btn-sm gap-2 text-current normal-case px-2 sm:px-3" aria-label="Pilih ruangan aktif">
            <x-heroicon name="building" class="w-5 h-5 shrink-0" />
            <span class="hidden sm:inline font-semibold text-sm">Pilih Unit</span>
            <span class="sm:hidden inline-flex items-center rounded bg-[var(--color-surface)] px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)] whitespace-nowrap">Unit</span>
        </a>
    @endif

    <div class="flex-1 flex justify-center min-w-0">
        <div class="dropdown dropdown-center" :class="{ 'dropdown-open': open }" x-data="{ open: false }">
            <button type="button" class="btn btn-ghost btn-sm gap-2 text-current normal-case px-2 sm:px-3" @click="open = !open" :aria-expanded="open" aria-label="Pindah modul">
                <x-heroicon :name="$currentIcon" class="w-5 h-5 shrink-0" />
                <span class="hidden md:inline font-semibold text-sm max-w-[180px] truncate">{{ $currentLabel }}</span>
                <x-heroicon name="chevron-down" class="w-4 h-4 shrink-0 transition-transform duration-200" x-bind:class="open ? 'rotate-180' : ''" />
            </button>
            <div class="dropdown-content z-[1002] mt-2 w-64 rounded-box border border-[var(--color-border)] bg-base-100 p-2 shadow-lg text-[var(--color-text)]"
                 x-show="open" x-cloak
                 x-transition:enter="transition ease-out duration-100" x-transition:enter-start="transform opacity-0 scale-y-95" x-transition:enter-end="transform opacity-100 scale-y-100"
                 x-transition:leave="transition ease-in duration-75" x-transition:leave-start="transform opacity-100 scale-y-100" x-transition:leave-end="transform opacity-0 scale-y-95"
                 @click.outside="open = false">
                <div class="px-3 pt-1 pb-2 text-[11px] font-semibold uppercase tracking-wide text-[var(--color-text-muted)]">Pindah Modul</div>
                @forelse ($modules as $module)
                    @php $moduleActive = request()->routeIs($module['match']); @endphp
                    <a href="{{ route($module['route']) }}" @click="open = false"
                       class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-[var(--color-surface)] {{ $moduleActive ? 'bg-[var(--color-primary)]/10 font-semibold text-[var(--color-primary)]' : '' }}"
                       @if($moduleActive) aria-current="page" @endif>
                        <x-heroicon :name="$module['icon']" class="w-5 h-5 shrink-0" />
                        <span class="truncate">{{ $module['label'] }}</span>
                        @if ($moduleActive)
                            <x-heroicon name="check" class="w-4 h-4 ml-auto shrink-0" />
                        @endif
                    </a>
                @empty
                    <div class="px-3 py-2 text-sm text-[var(--color-text-muted)]">Tidak ada modul lain yang diizinkan.</div>
                @endforelse
                <div class="my-1 border-t border-[var(--color-border)]"></div>
                <a href="{{ route('portal') }}" @click="open = false"
                   class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold hover:bg-[var(--color-surface)] {{ $portalActive ? 'bg-[var(--color-primary)]/10 text-[var(--color-primary)]' : '' }}"
                   @if($portalActive) aria-current="page" @endif>
                    <x-heroicon name="squares-2x2" class="w-5 h-5 shrink-0" />
                    <span>Semua Modul</span>
                </a>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <div class="dropdown dropdown-end" :class="{ 'dropdown-open': open }" x-data="{ open: false }">
            <button type="button" class="btn btn-ghost gap-2 px-1.5 py-1 text-current hover:bg-transparent hover:border-transparent" @click="open = !open" :aria-expanded="open" aria-label="Menu akun">
                <span class="hidden max-w-[160px] truncate lg:inline-block">{{ $user->name }}</span>
                <div class="w-9 h-9 rounded-full bg-red-100 text-[var(--color-primary)] grid place-items-center font-extrabold text-sm">{{ $_initials }}</div>
            </button>
            <div class="dropdown-content z-[1002] mt-2 w-48 rounded-box border border-[var(--color-border)] bg-base-100 py-1 shadow-lg text-[var(--color-text)]"
                 x-show="open" x-cloak
                 x-transition:enter="transition ease-out duration-100" x-transition:enter-start="transform opacity-0 scale-y-95" x-transition:enter-end="transform opacity-100 scale-y-100"
                 x-transition:leave="transition ease-in duration-75" x-transition:leave-start="transform opacity-100 scale-y-100" x-transition:leave-end="transform opacity-0 scale-y-95"
                 @click.outside="open = false">
                <a href="{{ route('portal') }}" class="block px-4 py-2 text-sm hover:bg-[var(--color-surface)]">Portal</a>
                @if ($profileRoute)
                    @if ($profileModal)
                        <button type="button" class="block w-full text-left px-4 py-2 text-sm hover:bg-[var(--color-surface)]" @click="open = false; $dispatch('open-profile-modal')">Pengaturan</button>
                    @else
                        <a href="{{ route($profileRoute) }}" class="block px-4 py-2 text-sm hover:bg-[var(--color-surface)]">Pengaturan</a>
                    @endif
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-[var(--color-surface)]">Keluar</button>
                </form>
            </div>
        </div>
    </div>
</header>
