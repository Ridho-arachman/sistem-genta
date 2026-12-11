<?php

namespace App\Http\Controllers;

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Exports\LaporanXlsxExport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use App\Services\CsvExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Laporan::with(['dapur', 'createdBy'])->latest();

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qry) use ($q) {
                $qry->whereHas('dapur', fn ($d) => $d->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('createdBy', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                    ->orWhere('catatan', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('dapur_id')) {
            $query->where('dapur_id', $request->dapur_id);
        }

        if ($request->filled('kabupaten_kota')) {
            $query->whereHas('dapur', fn ($d) => $d->where('kabupaten_kota', $request->kabupaten_kota));
        }

        if ($request->filled('kecamatan')) {
            $query->whereHas('dapur', fn ($d) => $d->where('kecamatan', $request->kecamatan));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $laporans = $query->paginate(10)->withQueryString();

        $badgeMap = [
            'diperiksa' => 'badge-success',
            'temuan' => 'badge-error',
            'tindak lanjut' => 'badge-warning',
            'selesai' => 'badge-success',
        ];

        $laporanRows = $laporans->map(function ($l) use ($badgeMap) {
            $dapur = $l->dapur;

            return [
                'id' => $l->id,
                'tanggal' => $l->created_at->format('d M Y'),
                'lokasi' => $dapur->nama ?? '-',
                'pengawas' => $l->createdBy->name ?? '-',
                'status' => ucfirst(str_replace('_', ' ', $l->status->value)),
                'badgeClass' => $badgeMap[$l->status->value] ?? 'badge-info',
                'date' => $l->created_at->format('Y-m-d'),
                'provinsi' => $dapur->provinsi ?? '-',
                'kabupaten_kota' => $dapur->kabupaten_kota ?? '-',
                'kecamatan' => $dapur->kecamatan ?? '-',
            ];
        })->toArray();

        // Opsi kabupaten/kota dan kecamatan dari satu sumber: config('banten.*')
        $allKecamatanMap = collect(config('banten.kabupaten_kota'))->mapWithKeys(fn ($kab) => [
            $kab => collect(config('banten.kecamatan')[$kab] ?? [])->values(),
        ]);

        $filterOptions = [
            'provinsi' => collect([config('banten.provinsi')]),
            'kabupaten_kota' => collect(config('banten.kabupaten_kota'))->sort()->values(),
            'kecamatan' => $allKecamatanMap->flatten()->unique()->sort()->values(),
        ];

        $prefix = $user->isPimpinan() ? 'pimpinan' : 'admin';

        return view('admin.laporan.index', compact('laporans', 'laporanRows', 'allKecamatanMap', 'filterOptions'))
            ->with('indexRoute', "{$prefix}.laporan.index")
            ->with('showRoute', "{$prefix}.laporan.show")
            ->with('exportRoute', "{$prefix}.laporan.export");
    }

    public function indexPengawas(Request $request)
    {
        $user = $request->user();
        $query = Laporan::with('dapur', 'createdBy')
            ->where('created_by', $user->id);

        if ($request->filled('dapur_id')) {
            $query->where('dapur_id', $request->dapur_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $laporans = $query->latest()->paginate(10)->withQueryString();

        $dapurs = Dapur::forUser($request->user())->get();

        return view('pengawas.laporan.index', compact('laporans', 'dapurs'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Laporan::class);

        $user = $request->user();

        // Validasi dapur harus milik pengawas yang login
        $dapurRule = $user->isPengawas()
            ? 'required|exists:dapurs,id|in:'.implode(',', $user->getAccessibleDapurIds())
            : 'required|exists:dapurs,id';

        $validated = $request->validate([
            'dapur_id' => $dapurRule,
            'catatan' => 'nullable|string|max:2000',
            // Satu foto tunggal (selfie/foto utama) — wajib data URL gambar base64.
            'selfie_photo' => [
                'required',
                'string',
                'regex:/^data:image\/(jpg|jpeg|png|webp);base64,/',
                function ($attribute, $value, $fail) {
                    $parts = explode(',', $value, 2);
                    if (count($parts) !== 2 || base64_decode($parts[1], true) === false) {
                        $fail('Foto tidak valid.');

                        return;
                    }
                    $decoded = base64_decode($parts[1]);
                    $maxBytes = 5 * 1024 * 1024; // 5 MB
                    if (strlen($decoded) > $maxBytes) {
                        $fail('Foto maksimal 5 MB.');
                    }
                },
            ],
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'address' => 'required|string|max:500',
            // 5 hasil indikator (wajib diisi semua)
            'hasil' => 'required|array|size:5',
            'hasil.*' => ['required', Rule::enum(HasilIndikator::class)],
        ]);

        // Simpan foto selfie sebagai file di storage (bukan base64 di DB)
        $selfiePhoto = $validated['selfie_photo'];
        $photoPath = null;
        if (str_starts_with($selfiePhoto, 'data:')) {
            [$type, $data] = explode(';', $selfiePhoto, 2);
            [, $data] = explode(',', $data, 2);
            $data = base64_decode($data);
            // Ekstensi hanya dari allowlist gambar; sisanya disimpan sebagai jpg supaya
            // file yang bisa dieksekusi (mis. .php) tidak pernah masuk storage publik.
            $extension = 'jpg';
            if (str_starts_with($type, 'data:image/') && preg_match('/image\/(\w+)/', $type, $m) && in_array($m[1], ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $extension = $m[1];
            }
            $filename = 'laporan-selfies/'.uniqid('lpr_', true).'.'.$extension;
            Storage::disk('public')->put($filename, $data);
            $photoPath = $filename;
        }

        $hasil = array_values($validated['hasil']);
        $status = Laporan::statusFromHasil($hasil);

        return DB::transaction(function () use ($user, $validated, $hasil, $status, $photoPath) {
            Dapur::whereKey($validated['dapur_id'])->lockForUpdate()->first();
            User::whereKey($user->id)->lockForUpdate()->first();

            // shortcut: baris check-in geofence tidak punya indikator, jadi tidak dihitung
            // sebagai laporan; upgrade ke tabel absensi bila kehadiran perlu diaudit.
            $laporanHariIni = Laporan::whereDate('created_at', today())
                ->whereNotNull('kebersihan_sanitasi');

            if ((clone $laporanHariIni)->where('dapur_id', $validated['dapur_id'])->exists()) {
                return redirect()->route('pengawas.laporan.index')
                    ->with('status', 'Dapur ini sudah dilaporkan hari ini.');
            }

            $dapurDilaporkan = (clone $laporanHariIni)
                ->where('created_by', $user->id)
                ->distinct()
                ->count('dapur_id');

            if ($dapurDilaporkan >= 5) {
                return redirect()->route('pengawas.laporan.index')
                    ->with('status', 'Maksimal 5 dapur per hari per pengawas.');
            }

            // Create laporan first (need ID for folder)
            $laporan = Laporan::create([
                'dapur_id' => $validated['dapur_id'],
                'status' => $status,
                'catatan' => $validated['catatan'] ?? null,
                'selfie_photo' => $photoPath,
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'address' => $validated['address'],
                'kebersihan_sanitasi' => $hasil[0] ?? HasilIndikator::SesuaiStandar->value,
                'penyimpanan_bahan' => $hasil[1] ?? HasilIndikator::SesuaiStandar->value,
                'proses_pengolahan' => $hasil[2] ?? HasilIndikator::SesuaiStandar->value,
                'distribusi_makanan' => $hasil[3] ?? HasilIndikator::SesuaiStandar->value,
                'peralatan_fasilitas' => $hasil[4] ?? HasilIndikator::SesuaiStandar->value,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            // Tutup hanya laporan diperiksa lama di dapur yang sama. Temuan dan
            // tindak lanjut dipertahankan sebagai riwayat yang bisa diaudit.
            Laporan::withoutGlobalScopes()
                ->where('dapur_id', $validated['dapur_id'])
                ->where('id', '!=', $laporan->id)
                ->where('status', LaporanStatus::Diperiksa->value)
                ->update([
                    'status' => LaporanStatus::Selesai->value,
                    'updated_by' => $user->id,
                    'updated_at' => now(),
                ]);

            return redirect()->route('pengawas.laporan.index')
                ->with('status', 'Laporan berhasil dikirim.');
        });
    }

    public function show(string $laporan)
    {
        $laporan = Laporan::with(['dapur', 'createdBy'])->findOrFail($laporan);

        $user = auth()->user();

        // Pengawas hanya boleh lihat laporan buatan sendiri. Bandingkan sebagai
        // string karena $user->id bisa berupa Ulid objek.
        if ($user->hasRole('pengawas') && (string) $user->id !== $laporan->created_by) {
            abort(403);
        }

        if ($user->isPengawas()) {
            return view('pengawas.laporan.show', compact('laporan'));
        }

        $prefix = $user->isPimpinan() ? 'pimpinan' : 'admin';

        return view('admin.laporan.show', compact('laporan'))
            ->with('indexRoute', "{$prefix}.laporan.index");
    }

    public function export(Request $request)
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole(['admin', 'pimpinan', 'pengawas'])) {
            abort(403);
        }

        $query = Laporan::with('createdBy', 'dapur')->latest();

        if ($user->isPengawas()) {
            $query->where('created_by', $user->id);
        }

        if ($request->filled('dapur_id')) {
            $query->where('dapur_id', $request->dapur_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        if ($request->filled('kabupaten_kota')) {
            $query->whereHas('dapur', fn ($d) => $d->where('kabupaten_kota', $request->kabupaten_kota));
        }

        if ($request->filled('kecamatan')) {
            $query->whereHas('dapur', fn ($d) => $d->where('kecamatan', $request->kecamatan));
        }

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($qry) use ($q) {
                $qry->whereHas('dapur', fn ($d) => $d->where('nama', 'like', "%{$q}%"))
                    ->orWhereHas('createdBy', fn ($u) => $u->where('name', 'like', "%{$q}%"))
                    ->orWhere('catatan', 'like', "%{$q}%");
            });
        }

        $laporans = $query->latest()->get();
        $filename = 'laporan-pengawasan-'.now()->format('Ymd_His');
        $format = $request->get('format', 'xlsx');

        if ($format === 'pdf') {
            // Group Laporan by Kabupaten/Kota -> Kecamatan -> Dapur untuk PDF
            $grouped = [];
            foreach ($laporans as $laporan) {
                $dapur = $laporan->dapur;
                $kab = $dapur?->kabupaten_kota ?? '-';
                $kec = $dapur?->kecamatan ?? '-';
                $dapurNama = $dapur?->nama ?? '-';

                if (! isset($grouped[$kab])) {
                    $grouped[$kab] = [];
                }
                if (! isset($grouped[$kab][$kec])) {
                    $grouped[$kab][$kec] = [];
                }
                $grouped[$kab][$kec][$dapurNama][] = $laporan;
            }

            return view('admin.laporan.print', compact('grouped', 'filename'));
        }

        if ($format === 'csv') {
            $header = ['Tanggal', 'Dapur', 'Pengawas', 'Status', 'Catatan', 'Kebersihan', 'Penyimpanan', 'Pengolahan', 'Distribusi', 'Peralatan', 'Latitude', 'Longitude'];
            $rows = $laporans->map(fn ($l) => [
                $l->created_at->format('Y-m-d H:i:s'),
                $l->dapur->nama ?? '-',
                $l->createdBy->name ?? '-',
                $l->status->value ?? '-',
                $l->catatan ?? '-',
                $l->kebersihan_sanitasi?->value ?? '-',
                $l->penyimpanan_bahan?->value ?? '-',
                $l->proses_pengolahan?->value ?? '-',
                $l->distribusi_makanan?->value ?? '-',
                $l->peralatan_fasilitas?->value ?? '-',
                (string) ($l->latitude ?? '-'),
                (string) ($l->longitude ?? '-'),
            ]);

            $csv = CsvExport::csv($header, $rows);

            return response($csv)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}.csv\"");
        }

        $exporter = new LaporanXlsxExport(
            $request->start_date,
            $request->end_date,
            $request->dapur_id,
            $user->isPengawas() ? $user->id : null,
            $request->status,
            $request->kabupaten_kota,
            $request->kecamatan,
            $request->search,
        );

        return response($exporter->generate())
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}.xlsx\"");
    }
}
