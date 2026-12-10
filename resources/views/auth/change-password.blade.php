@extends('layouts.base', ['pageTitle' => 'Ubah Password', 'mainClass' => 'flex items-center justify-center px-4 py-4 sm:py-8'])

@section('content')
<div class="w-full max-w-md bg-base-100 border border-[var(--color-border)] shadow-lg p-5 sm:p-8">
    <div class="text-center mb-5">
        <img src="{{ asset('logo.png') }}" alt="GENTA Banten" class="mx-auto mb-3 h-12 w-12 object-contain">
        <h1 class="text-2xl font-bold tracking-tight text-[var(--color-secondary)] sm:text-3xl">Ubah Password</h1>
        <p class="mt-1 text-sm text-[var(--color-text-muted)] sm:text-base">Untuk keamanan akun, Anda wajib mengganti password sebelum melanjutkan.</p>
    </div>

    @if (session('warning'))
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800" role="alert">
            {{ session('warning') }}
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-5 rounded-xl border border-[var(--color-border)] bg-[var(--color-surface)] px-4 py-3 text-sm text-[var(--color-text-muted)]">
        Gunakan password baru yang mudah Anda ingat, minimal 8 karakter. Setelah disimpan, Anda akan diarahkan ke halaman utama.
    </div>

    <form method="POST" action="{{ route('password.change.update') }}" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
        @csrf
        @method('PUT')

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-[var(--color-secondary)]">Password Baru</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" autofocus
                   class="input input-bordered min-h-12 w-full rounded-xl px-4 py-3.5 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)]/60 transition-all duration-200 {{ $errors->has('password') ? 'input-error' : '' }}"
                   placeholder="Minimal 8 karakter">
            @error('password')
                <p class="mt-2 flex items-center gap-1.5 text-sm text-red-600">
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-[var(--color-secondary)]">Konfirmasi Password Baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="input input-bordered min-h-12 w-full rounded-xl px-4 py-3.5 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)]/60 transition-all duration-200 {{ $errors->has('password_confirmation') ? 'input-error' : '' }}"
                   placeholder="Ulangi password baru">
            @error('password_confirmation')
                <p class="mt-2 flex items-center gap-1.5 text-sm text-red-600">
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <button type="submit" :disabled="loading" :aria-busy="loading"
                class="btn btn-primary w-full py-3 text-sm font-medium transition-all disabled:cursor-not-allowed disabled:opacity-50 sm:text-base">
            <span x-show="!loading">Simpan Password Baru</span>
            <span x-show="loading" x-cloak>Menyimpan...</span>
        </button>
    </form>

    <p class="mt-5 text-center text-xs text-[var(--color-text-muted)]">Anda tidak bisa melanjutkan ke sistem sebelum password berhasil diubah.</p>
</div>
@endsection
