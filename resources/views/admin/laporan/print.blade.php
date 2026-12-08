<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $filename ?? 'Laporan Pengawasan' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p.meta { color: #555; margin: 0 0 16px; }
        .no-print { margin-bottom: 12px; }
        .btn { padding: 8px 12px; border: 1px solid #333; background: #fff; cursor: pointer; }

        /* Group headers */
        .group-kab { color: #fff; font-size: 14px; font-weight: bold; padding: 8px 10px; margin-top: 20px; background: #1a1a1a; border-left: 4px solid #000; border-bottom: 2px solid #000; page-break-after: avoid; page-break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; display: inline-block; }
        .group-kec { color: #000; font-size: 13px; font-weight: bold; padding: 6px 10px; margin-top: 12px; margin-left: 20px; border-left: 4px solid #e50000; page-break-after: avoid; page-break-inside: avoid; }
        .group-dapur { color: #b20000; font-size: 12px; font-weight: bold; padding: 5px 10px; margin-top: 8px; margin-left: 40px; page-break-after: avoid; page-break-inside: avoid; }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 8px; page-break-inside: avoid; }
        th, td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; vertical-align: top; overflow: hidden; }
        th { font-size: 9px; text-transform: uppercase; background: #f5f5f5; }

        .status-badge { padding: 2px 6px; border-radius: 10px; font-size: 8px; font-weight: bold; }
        .status-diperiksa { color: #155724; background: #c3e6cb; }
        .status-temuan { color: #721c24; background: #f5c6cb; }
        .status-tindak_lanjut { color: #856404; background: #ffeeba; }
        .status-selesai { color: #0c5460; background: #bee5eb; }

        @media print {
            .no-print { display: none; }
            h1, p.meta { display: none; }
            @page {
                margin: 18mm 10mm 12mm 10mm;
                @top-center { content: "Laporan Pengawasan"; font: bold 12pt Arial, sans-serif; }
                @top-right { content: "Dicetak: {{ now()->format('d/m/Y H:i') }}"; font: 10pt Arial, sans-serif; color: #555; }
            }
            body { margin: 0; }
        }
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
    <h1>Laporan Pengawasan</h1>
    <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }}</p>

    @php $totalLaporan = 0; @endphp

    @foreach($grouped as $kab => $kecamatans)
        <div class="group-kab">{{ $kab }}</div>

        @foreach($kecamatans as $kec => $dapurs)
            <div class="group-kec">{{ $kec }}</div>

            @foreach($dapurs as $dapurNama => $laporans)
                <div class="group-dapur">{{ $dapurNama }}</div>

                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Dapur</th>
                            <th>Pengawas</th>
                            <th>Status</th>
                            <th>Catatan</th>
                            <th>Kebersihan</th>
                            <th>Penyimpanan</th>
                            <th>Pengolahan</th>
                            <th>Distribusi</th>
                            <th>Peralatan</th>
                            <th>Latitude</th>
                            <th>Longitude</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($laporans as $l)
                            @php $totalLaporan++; @endphp
                        <tr>
                            <td>{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
                            <td>{{ $dapurNama }}</td>
                            <td>{{ $l->createdBy->name ?? '-' }}</td>
                            <td>
                                <span class="status-badge status-{{ str_replace(' ', '_', strtolower($l->status->value ?? $l->status)) }}">
                                    {{ ucfirst($l->status->value ?? $l->status) }}
                                </span>
                            </td>
                            <td>{{ $l->catatan ?? '-' }}</td>
                            <td>{{ $l->kebersihan_sanitasi?->value ?? '-' }}</td>
                            <td>{{ $l->penyimpanan_bahan?->value ?? '-' }}</td>
                            <td>{{ $l->proses_pengolahan?->value ?? '-' }}</td>
                            <td>{{ $l->distribusi_makanan?->value ?? '-' }}</td>
                            <td>{{ $l->peralatan_fasilitas?->value ?? '-' }}</td>
                            <td>{{ $l->latitude ?? '-' }}</td>
                            <td>{{ $l->longitude ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach
        @endforeach
    @endforeach

    <p class="meta" style="margin-top: 16px; font-weight: bold;">Total: {{ $totalLaporan }} laporan</p>

    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
