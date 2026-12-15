@extends('admin.layouts.app', ['pageTitle' => 'Manajemen User'])

@section('page_content')
<x-admin::page-heading title="Manajemen User" subtitle="Kelola user pengawas, pimpinan, dan kepala dapur">
    <x-slot:actions>
        <div class="dropdown dropdown-end">
            <button class="btn btn-secondary dropdown-toggle">
                <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                <span>Export</span>
            </button>
            <ul class="dropdown-content z-[50] mt-2 w-full max-w-[calc(100vw-1rem)] rounded-box border border-[var(--color-border)] bg-base-100 py-2 shadow-lg">
                <li>
                    <a href="{{ route('admin.users.export', array_merge(request()->except('page'), ['format' => 'xlsx'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        <span>Excel</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.users.export', array_merge(request()->except('page'), ['format' => 'pdf'])) }}" class="flex items-center gap-2 px-3 py-2 text-sm hover:bg-[var(--color-base-200)]">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 002 2v14a2 2 0 002 2z"></path></svg>
                        <span>PDF</span>
                    </a>
                </li>
            </ul>
        </div>
        <a href="{{ route('admin.users.create') }}"
           class="btn btn-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            <span>Tambah User</span>
        </a>
        <a href="{{ route('admin.users.archive') }}"
           class="btn btn-secondary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
            <span>Arsip User</span>
        </a>
    </x-slot:actions>
</x-admin::page-heading>

<x-admin::panel>
    <x-slot:head>
        <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
            <div class="flex flex-wrap items-center gap-4">
                <h2 class="text-lg font-semibold text-[var(--color-secondary)]">Daftar User</h2>
                <span class="text-sm text-[var(--color-text-muted)]">{{ $users->total() }} user terdaftar</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="relative w-full sm:w-[240px]">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" name="search" value="{{ request('search') }}" form="filterForm" placeholder="Cari nama atau email..."
                           class="w-full pl-10 pr-4 py-2 bg-[var(--color-surface)] border border-[var(--color-border)] rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] focus:border-transparent"
                           @input.debounce.400ms="$refs.filterForm.submit()">
                </div>
                <a href="{{ route('admin.users') }}" class="btn btn-secondary whitespace-nowrap">Reset</a>
            </div>
        </div>
    </x-slot:head>

    {{-- Filter Form (server-side, GET, auto-submit on change) --}}
    <form novalidate id="filterForm" x-ref="filterForm" method="GET" action="{{ route('admin.users') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end mb-4 pb-4 border-b border-[var(--color-border)]">
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Role</label>
            <select name="role" class="select select-bordered w-full" @change="$refs.filterForm.submit()">
                <option value="">Semua Role</option>
                <option value="pengawas" {{ request('role') === 'pengawas' ? 'selected' : '' }}>Pengawas</option>
                <option value="pimpinan" {{ request('role') === 'pimpinan' ? 'selected' : '' }}>Pimpinan</option>
                <option value="kepala_dapur" {{ request('role') === 'kepala_dapur' ? 'selected' : '' }}>Kepala Dapur</option>
                <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
            </select>
        </div>
        <div class="flex flex-col gap-1.5">
            <label class="text-xs font-semibold text-[var(--color-text-muted)] uppercase">Status</label>
            <select name="status" class="select select-bordered w-full" @change="$refs.filterForm.submit()">
                <option value="">Semua Status</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Non-aktif</option>
                <option value="deleted" {{ request('status') === 'deleted' ? 'selected' : '' }}>Dihapus</option>
            </select>
        </div>
    </form>
</x-admin::panel>

<x-admin::panel>
    @if ($users->count() > 0)
        <x-admin::table>
                <x-slot:head>
                    <th class="min-w-[180px] max-w-[300px]">NAMA</th>
                    <th class="min-w-[100px] max-w-[140px]">PERAN</th>
                    <th class="min-w-[160px] hidden lg:table-cell">AKSES</th>
                    <th class="min-w-[70px] text-center">AKSI</th>
                </x-slot:head>
                    @foreach ($users as $user)
                    <tr>
                        <td class="min-w-0 max-w-[300px]">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="font-semibold text-[var(--color-secondary)] truncate line-clamp-1 min-w-0">{{ $user->name }}</span>
                                @if ($user->id === auth()->id())
                                    <span class="text-[10px] font-bold bg-[var(--color-primary)] text-white px-2 py-0.5 rounded-full flex-shrink-0">Anda</span>
                                @endif
                            </div>
                        </td>
                        <td class="min-w-0">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold truncate
                                @if($user->role === 'admin') bg-[var(--color-primary)]/15 text-[var(--color-primary)]
                                @elseif($user->role === 'pengawas') bg-[#22C55E15] text-[#166534]
                                @elseif($user->role === 'pimpinan') bg-[#F59E0B15] text-[#854D0E]
                                @else bg-[var(--color-border)] text-[var(--color-text-muted)]
                                @endif">
                                {{ $user->role_label }}
                            </span>
                        </td>
                        <td class="min-w-0 hidden lg:table-cell line-clamp-2 text-[13px] text-[var(--color-text)]">
                            {{ $user->access_description }}
                        </td>
                        <td class="min-w-0 text-center">
                            <div class="inline-flex gap-2 justify-center">
                                @if ($user->id !== auth()->id() && !$user->isAdmin())
                                    <a href="{{ route('admin.users.edit', $user) }}" 
                                       class="w-9 h-9 grid place-items-center rounded-lg bg-[#EFF6FF] text-[#2563EB] hover:bg-[#2563EB] hover:text-white transition-colors" 
                                       title="Edit" aria-label="Edit user {{ $user->name }}">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </a>
                                    @if (! $user->trashed())
                                        <button type="button" 
                                                x-on:click="$dispatch('open-delete-modal', { url: '{{ route('admin.users.destroy', $user) }}', name: @js($user->name) })"
                                                class="w-9 h-9 grid place-items-center rounded-lg bg-[#FEF2F2] text-[#EF4444] hover:bg-[#EF4444] hover:text-white transition-colors" 
                                                title="Hapus (Soft Delete)" aria-label="Hapus user {{ $user->name }}">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    @endif
                                @else
                                    <span class="text-[var(--color-text-muted)] text-sm">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
            </x-admin::table>
        <div class="px-4 py-4 border-t border-[var(--color-border)]">
            <x-admin::pagination :paginator="$users" label="user" />
        </div>
    @else
        <x-admin::empty-state title="Tidak Ada User" message="Belum ada user yang terdaftar">
            <x-slot:icon>
                <svg class="w-16 h-16 mx-auto text-[var(--color-text-muted)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
            </x-slot:icon>
            <x-slot:action>
                <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    <span>Tambah User Pertama</span>
                </a>
            </x-slot:action>
        </x-admin::empty-state>
    @endif
</x-admin::panel>

<!-- Alpine Delete Modal -->
<x-admin::confirm-modal event="open-delete-modal" title="Hapus User (Soft Delete)" confirm-label="Hapus" confirm-class="btn btn-primary" method="DELETE">
    <x-slot:icon>
        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
    </x-slot:icon>
    <x-slot:description>
        User <span x-text="name" class="font-semibold"></span> akan dipindahkan ke trash. Data riwayat (absensi, laporan, dll) tetap terjaga. Tindakan ini bisa dibatalkan via restore.
    </x-slot:description>
</x-admin::confirm-modal>
@endsection
