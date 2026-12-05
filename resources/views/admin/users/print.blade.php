<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $filename ?? 'Data User' }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        p.meta { color: #555; margin: 0 0 16px; }
        .no-print { margin-bottom: 12px; }
        .btn { padding: 8px 12px; border: 1px solid #333; background: #fff; cursor: pointer; }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 8px; page-break-inside: avoid; }
        th, td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; vertical-align: top; overflow: hidden; }
        th { font-size: 9px; text-transform: uppercase; background: #f5f5f5; }

        .role-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 6px; border-radius: 10px; font-size: 8px; font-weight: bold; }
        .role-admin { color: #1d4ed8; background: #dbeafe; }
        .role-pengawas { color: #166534; background: #dcfce7; }
        .role-pimpinan { color: #854d0e; background: #fef3c7; }
        .role-kepala_dapur { color: #7c3aed; background: #ede9fe; }

        @media print {
            .no-print { display: none; }
            h1, p.meta { display: none; }
            @page {
                margin: 18mm 10mm 12mm 10mm;
                @top-center { content: "Data User"; font: bold 12pt Arial, sans-serif; }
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
    <h1>Data User</h1>
    <p class="meta">Dicetak: {{ now()->format('d/m/Y H:i') }}</p>

    @php $totalUser = 0; @endphp

    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Dapur</th>
                <th>Akses</th>
                <th>Status</th>
                <th>Terdaftar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $u)
                @php $totalUser++; @endphp
                <tr>
                    <td>{{ $u->name }}</td>
                    <td>{{ $u->email }}</td>
                    <td>
                        <span class="role-badge role-{{ str_replace('_', '', strtolower($u->role)) }}">{{ $u->role_label ?? $u->role }}</span>
                    </td>
                    <td>
                        @if ($u->dapurs->count() > 0)
                            {{ $u->dapurs->pluck('nama')->implode(', ') }}
                        @elseif ($u->dapur?->nama)
                            {{ $u->dapur->nama }}
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $u->access_description ?? '-' }}</td>
                    <td>{{ $u->status_label }}</td>
                    <td>{{ $u->created_at->format('d/m/Y H:i') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="meta" style="margin-top: 16px; font-weight: bold;">Total: {{ $totalUser }} user</p>

    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
