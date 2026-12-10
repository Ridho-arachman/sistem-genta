@extends('layouts.base', ['pageTitle' => 'Ubah Password', 'mainClass' => 'flex items-center justify-center px-4 py-4 sm:py-8'])

@section('content')
<div class="w-full max-w-md bg-base-100 border border-[var(--color-border)] shadow-lg p-5 sm:p-8">
    <div class="text-center mb-5">
        <h1 class="text-2xl sm:text-3xl font-bold text-[var(--color-secondary)] tracking-tight">Ubah Password</h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm sm:text-base">Anda wajib mengubah password sebelum melanjutkan.</p>
    </div>

    <form method="POST" action="{{ route('password.change.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="password" class="block text-sm font-medium text-[var(--color-secondary)] mb-1.5">Password Baru</label>
            <div class="relative">
                <input id="password" type="password" name="password" required autocomplete="new-password"
                       class="input input-bordered w-full rounded-xl py-3.5 pl-10 pr-4 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)]/60 transition-all duration-200 min-h-12 {{ $errors->has('password') ? 'input-error' : '' }}" placeholder="Minimal 8 karakter">
                @error('password')
                    <p class="mt-2 text-sm text-red-600 flex items-center gap-1.5">
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-[var(--color-secondary)] mb-1.5">Konfirmasi Password Baru</label>
            <div class="relative">
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                       class="input input-bordered w-full rounded-xl py-3.5 pl-10 pr-4 text-sm text-[var(--color-text)] placeholder:text-[var(--color-text-muted)]/60 transition-all duration-200 min-h-12 {{ $errors->has('password_confirmation') ? 'input-error' : '' }}" placeholder="Ulangi password">
                @error('password_confirmation')
                    <p class="mt-2 text-sm text-red-600 flex items-center gap-1.5">
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-full py-3 text-sm sm:text-base font-medium transition-all">
            Ubah Password
        </button>
    </form>
</div>
@endsection
