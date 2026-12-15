@extends('layouts.base', ['pageTitle' => 'Lupa Password', 'mainClass' => 'flex items-center justify-center px-4 py-4 sm:py-8'])

@section('content')
<div class="w-full max-w-md bg-base-100 border border-border shadow-lg p-5 sm:p-8">
    <div class="text-center mb-5">
        <img src="{{ asset('logo.png') }}" alt="GENTA Banten" class="w-12 h-12 object-contain mx-auto mb-3">
        <h1 class="text-2xl sm:text-3xl font-bold text-secondary tracking-tight">GENTA <span class="text-primary">Banten</span></h1>
        <p class="text-text-muted mt-1 text-sm sm:text-base">Masukkan email Anda untuk menerima tautan reset password</p>
    </div>

    <form novalidate method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-secondary mb-1.5">Email</label>
            <div class="relative">
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                       class="input input-bordered w-full rounded-xl py-3.5 pl-10 pr-4 text-sm text-text placeholder:text-text-muted/60 transition-all duration-200 min-h-12" placeholder="Masukkan email Anda">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-5 h-5 text-text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
            <x-ui::form-error name="email" variant="padat" />
        </div>

        <button type="submit" class="btn btn-primary w-full py-3 text-sm sm:text-base font-medium">
            Kirim Tautan Reset
        </button>
    </form>

    <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="text-xs sm:text-sm text-primary hover:text-primary-dark font-medium transition-colors">
            ← Kembali ke Login
        </a>
    </div>
</div>
@endsection
