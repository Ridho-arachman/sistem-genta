@extends('layouts.app', ['pageTitle' => 'Pilih Ruangan'])

@section('content')
<div class="mx-auto max-w-2xl px-4 py-8">
    <h1 class="text-2xl font-bold text-[var(--color-secondary)] mb-2">Pilih Ruangan</h1>
    <p class="text-sm text-[var(--color-text-muted)] mb-6">Pilih ruangan aktif untuk melanjutkan.</p>

    @forelse ($rooms as $room)
        <form action="{{ route('room.switch') }}" method="POST" class="mb-3">
            @csrf
            <input type="hidden" name="room_id" value="{{ $room->id }}">
            <button type="submit" class="w-full text-left p-4 border border-[var(--color-border)] rounded-xl bg-white hover:bg-[var(--color-surface-hover)] transition-colors">
                <span class="block text-sm font-semibold text-[var(--color-text)]">{{ $room->nama }}</span>
                <span class="block text-xs text-[var(--color-text-muted)]">{{ $room->kode }}</span>
            </button>
        </form>
    @empty
        <p class="text-[var(--color-text-muted)]">Anda belum memiliki akses ke ruangan manapun. Hubungi administrator.</p>
    @endforelse
</div>
@endsection