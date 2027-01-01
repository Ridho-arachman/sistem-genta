@props([])

{{--
    Shell tabel standar halaman admin (table w-full + thead opsional).

    <x-ui::table>
        <x-slot:head>
            <th>NAMA</th>
            <th>PERAN</th>
        </x-slot:head>
        @foreach ($users as $user)
            <tr>...</tr>
        @endforeach
    </x-admin-table>
--}}
<div class="overflow-x-auto min-w-full">
    <p class="text-[10px] text-text-muted sm:hidden">Geser samping untuk melihat kolom lain</p>
    <table class="table w-full" {{ $attributes }}>
        @isset($head)
            <thead>
                <tr>{{ $head }}</tr>
            </thead>
        @endisset
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
