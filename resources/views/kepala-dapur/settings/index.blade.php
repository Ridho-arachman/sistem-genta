@extends('kepala-dapur.layouts.app', ['pageTitle' => 'Pengaturan Kepala Dapur'])

@section('page_content')
<x-kepala-dapur::page-heading title="Pengaturan" subtitle="Akun kepala dapur bersifat read-only" />

<x-kepala-dapur::panel title="Akun Anda">
    <dl class="text-sm space-y-3">
        <div class="flex justify-between gap-4 border-b border-[var(--color-border)] pb-2">
            <dt class="text-[var(--color-text-muted)]">Nama</dt>
            <dd class="font-semibold">{{ auth()->user()->name }}</dd>
        </div>
        <div class="flex justify-between gap-4 border-b border-[var(--color-border)] pb-2">
            <dt class="text-[var(--color-text-muted)]">Email</dt>
            <dd class="font-semibold">{{ auth()->user()->email }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-[var(--color-text-muted)]">Peran</dt>
            <dd class="font-semibold">Kepala Dapur (read-only)</dd>
        </div>
    </dl>
    <p class="text-xs text-[var(--color-text-muted)] mt-4">Anda hanya dapat memantau data dapur yang ditugaskan kepada Anda. Semua fitur tulis (laporan, edit, hapus) tidak tersedia untuk peran ini.</p>
</x-kepala-dapur::panel>

@endsection
