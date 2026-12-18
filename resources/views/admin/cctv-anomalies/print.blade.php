<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $filename ?? 'Laporan Anomali CCTV' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p.meta { color: #555; margin: 0 0 16px; }
        .no-print { margin-bottom: 12px; }
        .btn { padding: 8px 12px; border: 1px solid #333; background: #fff; cursor: pointer; }

        .header-title { font-size: 18px; font-weight: bold; margin: 0 0 4px; }
        .header-sub { color: #555; margin: 0 0 8px; font-size: 12px; }
        .header-meta { color: #555; font-size: 11px; margin: 0 0 16px; }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 8px; page-break-inside: avoid; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; vertical-align: top; overflow: hidden; }
        th { font-size: 10px; text-transform: uppercase; background: #f5f5f5; }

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

        .footer {
            margin-top: 16px;
            font-size: 10px;
            color: #555;
            text-align: center;
            border-top: 1px solid #ccc;
            padding-top: 8px;
        }

        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="watermark"><img src="{{ asset('logo.png') }}" alt="Watermark"></div>
    <div class="no-print"><button class="btn" onclick="window.print()">Cetak / Simpan PDF</button> <button class="btn" onclick="window.history.back()">Kembali</button></div>

    <h1 class="header-title">Laporan Anomali CCTV</h1>
    <p class="header-sub">GENTA Pangan Banten</p>
    <p class="header-meta">
        Periode: {{ $startDate ? \Carbon\Carbon::parse($startDate)->format('d/m/Y') : 'Awal' }} - {{ $endDate ? \Carbon\Carbon::parse($endDate)->format('d/m/Y') : 'Sekarang' }} |
        Dicetak: {{ now()->format('d/m/Y H:i') }}
    </p>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>CCTV</th>
                <th>Dapur</th>
                <th>Area/Kamera</th>
                <th>Deskripsi</th>
                <th>Dilaporkan</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse ($anomalies as $anomaly)
            <tr>
                <td>{{ $no++ }}</td>
                <td>{{ $anomaly->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $anomaly->cctv->display_name }}</td>
                <td>{{ $anomaly->cctv->dapur->nama }}</td>
                <td>{{ $anomaly->cctv->section ?? '-' }} / Cam {{ $anomaly->cctv->camera_number ?? '-' }}</td>
                <td class="max-w-xs">{{ $anomaly->description }}</td>
                <td>{{ $anomaly->admin?->name ?? 'Sistem (otomatis)' }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="padding: 40px 0; text-align: center; color: #666;">Tidak ada anomali pada periode yang dipilih</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <p class="footer">Dicetak otomatis oleh sistem GENTA Pangan Banten</p>

    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
