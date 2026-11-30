<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $filename ?? 'Data Dapur' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p.meta { color: #555; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        @media print { .no-print { display: none; } body { margin: 0; } }
        .no-print { margin-bottom: 12px; }
        .btn { display: inline-block; padding: 8px 12px; border: 1px solid #333; background: #fff; cursor: pointer; }
    </style>
</head>
<body>
    <div class="no-print"><button class="btn" onclick="window.print()">Cetak / Simpan PDF</button></div>
    <h1>Data Dapur</h1>
    <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Total: {{ $dapurs->count() }}</p>
    <table>
        <thead><tr><th>Nama</th><th>Provinsi</th><th>Kab/Kota</th><th>Kecamatan</th><th>Kelurahan</th><th>Alamat</th><th>Kepala Dapur</th><th>Pengawas</th><th>CCTV</th></tr></thead>
        <tbody>
            @foreach($dapurs as $d)
            <tr>
                <td>{{ $d->nama }}</td>
                <td>{{ $d->provinsi ?? '-' }}</td>
                <td>{{ $d->kabupaten_kota ?? '-' }}</td>
                <td>{{ $d->kecamatan ?? '-' }}</td>
                <td>{{ $d->kelurahan ?? '-' }}</td>
                <td>{{ $d->alamat ?? '-' }}</td>
                <td>{{ $d->kepalaDapur->name ?? '-' }}</td>
                <td>{{ $d->pengawas->count() }}</td>
                <td>{{ $d->cctvs_count }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
