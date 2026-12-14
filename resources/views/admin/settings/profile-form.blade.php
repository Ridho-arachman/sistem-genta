@props([
    'user',
    'modal' => false,
])

<form novalidate method="POST" action="{{ route('admin.settings.profile.update') }}">
    @csrf
    <input type="hidden" name="_method" value="PUT">

    <div class="mb-6">
        <label for="name" class="block text-sm font-medium text-[var(--color-secondary)] mb-1">Nama Lengkap</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="input input-bordered w-full" required>
        @error('name')
            <p class="mt-2 text-sm text-red-600 flex items-center gap-1.5">
                <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 11-2 0 1 1 0 012 0z" clip-rule="evenodd"></path></svg>
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    <div class="mb-6">
        <label for="email" class="block text-sm font-medium text-[var(--color-secondary)] mb-1">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="input input-bordered w-full" required>
        @error('email')
            <p class="mt-2 text-sm text-red-600 flex items-center gap-1.5">
                <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 11-2 0 1 1 0 012 0z" clip-rule="evenodd"></path></svg>
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    <div class="mb-6">
        <label for="password" class="block text-sm font-medium text-[var(--color-secondary)] mb-1">Password Baru <span class="text-[var(--color-text-muted)]">(kosongkan jika tidak diubah)</span></label>
        <input type="password" id="password" name="password" class="input input-bordered w-full" autocomplete="new-password">
        @error('password')
            <p class="mt-2 text-sm text-red-600 flex items-center gap-1.5">
                <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 11-2 0 1 1 0 012 0z" clip-rule="evenodd"></path></svg>
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    <div class="mb-6">
        <label for="password_confirmation" class="block text-sm font-medium text-[var(--color-secondary)] mb-1">Konfirmasi Password Baru</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="input input-bordered w-full" autocomplete="new-password">
    </div>

    <div class="flex gap-3 justify-end">
        @if($modal)
            <button type="button" class="btn btn-secondary" x-on:click="$dispatch('close-profile-modal')">Batal</button>
        @else
            <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Batal</a>
        @endif
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
    </div>
</form>
