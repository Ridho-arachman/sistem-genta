@props([
    'user',
    'modal' => false,
])

<form novalidate method="POST" action="{{ route('admin.settings.profile.update') }}">
    @csrf
    <input type="hidden" name="_method" value="PUT">

    <div class="mb-6">
        <label for="name" class="block text-sm font-medium text-secondary mb-1">Nama Lengkap</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="input input-bordered w-full" required>
        <x-ui::form-error name="name" />
    </div>

    <div class="mb-6">
        <label for="email" class="block text-sm font-medium text-secondary mb-1">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="input input-bordered w-full" required>
        <x-ui::form-error name="email" />
    </div>

    <div class="mb-6">
        <label for="password" class="block text-sm font-medium text-secondary mb-1">Password Baru <span class="text-text-muted">(kosongkan jika tidak diubah)</span></label>
        <input type="password" id="password" name="password" class="input input-bordered w-full" autocomplete="new-password">
        <x-ui::form-error name="password" />
    </div>

    <div class="mb-6">
        <label for="password_confirmation" class="block text-sm font-medium text-secondary mb-1">Konfirmasi Password Baru</label>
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
