<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $filename ?? 'Data CCTV' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p.meta { color: #555; margin: 0 0 16px; }
        .no-print { margin-bottom: 12px; }
        .btn { padding: 8px 12px; border: 1px solid #333; background: #fff; cursor: pointer; }

        /* Group headers */
        .group-kab { color: #fff; font-size: 14px; font-weight: bold; padding: 8px 10px; margin-top: 20px; background: #1a1a1a; border-left: 4px solid #000; border-bottom: 2px solid #000; page-break-after: avoid; page-break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .group-kec { color: #000; font-size: 13px; font-weight: bold; padding: 6px 10px; margin-top: 12px; margin-left: 20px; border-left: 4px solid #e50000; page-break-after: avoid; page-break-inside: avoid; }
        .group-dapur { color: #b20000; font-size: 12px; font-weight: bold; padding: 5px 10px; margin-top: 8px; margin-left: 40px; page-break-after: avoid; page-break-inside: avoid; }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 8px; page-break-inside: avoid; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; vertical-align: top; overflow: hidden; }
        th { font-size: 10px; text-transform: uppercase; }

        .status-badge { padding: 2px 6px; border-radius: 10px; font-size: 9px; font-weight: bold; }
        .status-online { color: #155724; }
        .status-offline { color: #721c24; }
        .status-maintenance { color: #856404; }

        @media print { .no-print { display: none; } body { margin: 0; } }
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 260px;
            height: auto;
            opacity: 0.15;
            z-index: -1;
            pointer-events: none;
            user-select: none;
        }
        .watermark img { width: 100%; height: auto; display: block; }
    </style>
</head>
<body>
    <div class="watermark"><img src="{{ asset('logo.png') }}" alt="Watermark"></div>
    <div class="no-print"><button class="btn" onclick="window.print()">Cetak / Simpan PDF</button> <button class="btn" onclick="window.history.back()">Kembali</button></div>
    <h1>Data CCTV</h1>
    <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }}</p>

    @php $totalCctv = 0; @endphp

    @foreach($grouped as $kab => $kecamatans)
        <div class="group-kab">{{ $kab }}</div>

        @foreach($kecamatans as $kec => $dapurs)
            <div class="group-kec">{{ $kec }}</div>

            @foreach($dapurs as $dapurNama => $cctvs)
                <div class="group-dapur">{{ $dapurNama }}</div>

                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Area</th>
                            <th>No. Kamera</th>
                            <th>Status</th>
                            <th>Stream Key</th>
                            <th>Terakhir Dicek</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cctvs as $c)
                            @php $totalCctv++; @endphp
                        <tr>
                            <td>{{ $c->nama }}</td>
                            <td>{{ $c->section ?? '-' }}</td>
                            <td>{{ $c->camera_number ?? '-' }}</td>
                            <td>
                                <span class="status-badge status-{{ $c->status }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                            </td>
                            <td>{{ $c->stream_key ?? '-' }}</td>
                            <td>{{ optional($c->last_checked_at)->format('d/m/Y H:i') ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach
        @endforeach
    @endforeach

    <p class="meta" style="margin-top: 16px; font-weight: bold;">Total: {{ $totalCctv }} kamera</p>

    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
