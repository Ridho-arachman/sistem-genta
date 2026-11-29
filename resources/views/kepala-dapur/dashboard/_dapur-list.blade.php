<!-- Panel daftar dapur yang ditugaskan dengan status CCTV per dapur -->
<x-kepala-dapur::panel title="Dapur Terpantau" subtitle="Status CCTV dapur yang Anda kelola" icon="home">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse ($dapurs as $dapur)
            @include('kepala-dapur.dashboard._dapur-card', ['dapur' => $dapur])
        @empty
            <div class="col-span-full text-center text-[var(--color-text-muted)] py-16">
                <p class="text-lg">Belum ada dapur yang ditugaskan ke Anda.</p>
                <p class="text-sm mt-1">Hubungi admin untuk ditetapkan sebagai kepala dapur.</p>
            </div>
        @endforelse
    </div>
</x-kepala-dapur::panel>
