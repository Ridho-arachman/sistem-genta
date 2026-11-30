<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $filename ?? 'Data CCTV' }}</title>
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
    <h1>Data CCTV</h1>
    <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }} | Total: {{ $cctvs->count() }}</p>
    <table>
        <thead><tr><th>Nama</th><th>Dapur</th><th>Area</th><th>No. Kamera</th><th>Status</th><th>Stream Key</th><th>Terakhir Dicek</th></tr></thead>
        <tbody>
            @foreach($cctvs as $c)
            <tr>
                <td>{{ $c->nama }}</td>
                <td>{{ $c->dapur->nama ?? '-' }}</td>
                <td>{{ $c->section ?? '-' }}</td>
                <td>{{ $c->camera_number ?? '-' }}</td>
                <td>{{ $c->status }}</td>
                <td>{{ $c->stream_key ?? '-' }}</td>
                <td>{{ optional($c->last_checked_at)->format('d/m/Y H:i') ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
