<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $filename ?? 'Laporan Pengawasan' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p.meta { color: #555; margin: 0 0 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        @media print { .no-print { display: none; } body { margin: 0; } @page { size: landscape; } }
        .no-print { margin-bottom: 12px; }
        .btn { display: inline-block; padding: 8px 12px; border: 1px solid #333; background: #fff; cursor: pointer; }
    </style>
</head>
<body>
    <div class="no-print"><button class="btn" onclick="window.print()">Cetak / Simpan PDF</button></div>
    <h1>Laporan Pengawasan</h1>
    <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Total: {{ $laporans->count() }}</p>
    <table>
        <thead><tr><th>Tanggal</th><th>Dapur</th><th>Pengawas</th><th>Status</th><th>Catatan</th><th>Kebersihan</th><th>Penyimpanan</th><th>Pengolahan</th><th>Distribusi</th><th>Peralatan</th></tr></thead>
        <tbody>
            @foreach($laporans as $l)
            <tr>
                <td>{{ $l->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $l->dapur->nama ?? '-' }}</td>
                <td>{{ $l->createdBy->name ?? '-' }}</td>
                <td>{{ $l->status->value ?? '-' }}</td>
                <td>{{ $l->catatan ?? '-' }}</td>
                <td>{{ $l->kebersihan_sanitasi?->value ?? '-' }}</td>
                <td>{{ $l->penyimpanan_bahan?->value ?? '-' }}</td>
                <td>{{ $l->proses_pengolahan?->value ?? '-' }}</td>
                <td>{{ $l->distribusi_makanan?->value ?? '-' }}</td>
                <td>{{ $l->peralatan_fasilitas?->value ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
