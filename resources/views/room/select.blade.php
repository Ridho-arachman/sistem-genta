@extends('admin.layouts.app', ['pageTitle' => 'Pilih Ruangan'])

@section('page_content')
<div class="mb-8">
    <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-secondary)] mb-2">Pilih Ruangan Aktif</h1>
    <p class="text-sm sm:text-base text-[var(--color-text-muted)]">
        Pilih satu ruangan untuk dijadikan ruangan aktif Anda. Ruangan aktif menentukan data yang dapat
        Anda lihat dan kelola di setiap modul, dan Anda dapat menggantinya kapan saja.
    </p>
</div>

@if (session('status'))
    <div class="mb-6 flex items-center gap-2 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
        <x-heroicon name="check-circle" class="w-5 h-5 shrink-0" />
        <span>{{ session('status') }}</span>
    </div>
@endif

@if ($rooms->isEmpty())
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-center">
        <h2 class="text-lg font-semibold text-amber-800 mb-2">Tidak ada ruangan yang dapat diakses</h2>
        <p class="text-sm text-amber-800">Akun Anda belum memiliki akses ke ruangan manapun. Hubungi administrator untuk mendapatkan akses.</p>
    </div>
@else
    <form method="POST" action="{{ route('room.switch') }}">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ($rooms as $room)
                @php $isActiveRoom = $activeRoom && $room->id === $activeRoom->id; @endphp
                <label class="flex h-full items-start gap-3 rounded-xl border border-[var(--color-border)] bg-white p-4 sm:p-6 cursor-pointer transition-colors hover:bg-[var(--color-surface-hover)]">
                    <input type="radio"
                           name="room_id"
                           value="{{ $room->id }}"
                           class="radio mt-1 shrink-0 text-[var(--color-primary)]"
                           @checked($isActiveRoom)>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-sm font-semibold text-[var(--color-secondary)] truncate">{{ $room->nama }}</h3>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded bg-[var(--color-surface)] px-2 py-0.5 text-[10px] font-medium text-[var(--color-text-muted)]">{{ $room->kode }}</span>
                            @if ($isActiveRoom)
                                <span class="inline-flex items-center gap-1 rounded bg-[var(--color-primary)]/10 px-2.5 py-0.5 text-[10px] font-medium text-[var(--color-primary)]">
                                    <x-heroicon name="check" class="w-3 h-3" />
                                    Ruangan aktif
                                </span>
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-[var(--color-text-muted)] line-clamp-2">{{ $room->tipe_label }} · {{ $room->full_path }}</p>
                    </div>
                </label>
            @endforeach
        </div>

        @error('room_id')
            <p class="mt-4 text-sm text-red-600">{{ $message }}</p>
        @enderror

        <div class="mt-6 flex justify-end">
            <button type="submit" class="btn btn-primary w-full sm:w-auto">Lanjutkan</button>
        </div>
    </form>
@endif
@endsection