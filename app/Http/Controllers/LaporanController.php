<?php

namespace App\Http\Controllers;

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Exports\LaporanXlsxExport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use App\Services\CsvExport;
use App\Services\GeofenceService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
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

        $prefix = $this->roleViewFolder();

        return view("{$prefix}.laporan.index", compact('laporans', 'laporanRows', 'allKecamatanMap', 'filterOptions'))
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

    public function store(Request $request, GeofenceService $geofence)
    {
        $user = $request->user();

        // Validasi dapur harus milik pengawas yang login
        $dapurRule = $user->isPengawas()
            ? 'required|exists:dapurs,id|in:'.implode(',', $user->getAccessibleDapurIds())
            : 'required|exists:dapurs,id';

        $validated = $request->validate([
            'dapur_id' => $dapurRule,
            'catatan' => 'nullable|string|max:2000',
            // Satu foto tunggal (selfie/foto utama) — wajib data URL gambar base64
            // dari kamera (mentah, tanpa watermark klien).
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
                    // Wajib berupa gambar valid (deteksi via GD).
                    if (@getimagesizefromstring($decoded) === false) {
                        $fail('Foto tidak valid.');
                    }
                },
            ],
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            // gps_accuracy wajib, meter, min 0.
            'gps_accuracy' => 'required|numeric|min:0',
            // gps_captured_at wajib ISO8601 dari klien.
            'gps_captured_at' => ['required', 'date'],
            // is_mock_location boolean; terima "1"/"0"/true/false, default false.
            'is_mock_location' => 'sometimes|boolean',
            // address diabaikan dari klien (server reverse-geocode sendiri). Jangan required.
            // 5 hasil indikator (wajib diisi semua)
            'hasil' => 'required|array|size:5',
            'hasil.*' => ['required', Rule::enum(HasilIndikator::class)],
        ]);

        $isMock = filter_var($validated['is_mock_location'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy = (float) $validated['gps_accuracy'];
        $capturedAt = $validated['gps_captured_at'];

        // Ambil dapur dan verifikasi akses pengawas (di luar transaksi dulu).
        $dapur = Dapur::whereKey($validated['dapur_id'])->first();
        abort_unless($dapur, 404);
        abort_unless($user->canAccessDapur($dapur->id), 403);

        // Validasi sinyal GPS bersama (mock, accuracy, umur, future skew).
        $geofence->validateGpsSignal($accuracy, $capturedAt, $isMock);

        // Validasi geofence dapur (koordinat ada, dalam radius). Hasilkan jarak.
        $distanceM = $geofence->validateGeofence($dapur, $latitude, $longitude);

        // Decode foto base64 dan re-encode ke JPEG kualitas 85 via GD (strip EXIF).
        $selfiePhoto = $validated['selfie_photo'];
        [$type, $data] = explode(';', $selfiePhoto, 2);
        [, $data] = explode(',', $data, 2);
        $rawBytes = base64_decode($data, true);

        // Guard dimensi untuk mencegah decompression bomb dari file 5 MB.
        $imageDims = @getimagesizefromstring($rawBytes);
        if ($imageDims === false) {
            return redirect()->route('pengawas.laporan.index')->withErrors(['selfie_photo' => 'Foto tidak valid.'])->withInput();
        }
        if ($imageDims[0] > 4096 || $imageDims[1] > 4096) {
            return redirect()->route('pengawas.laporan.index')->withErrors(['selfie_photo' => 'Foto terlalu besar, maksimal 4096 piksel. Ambil ulang foto.'])->withInput();
        }

        $image = imagecreatefromstring($rawBytes);
        if ($image === false) {
            return redirect()->route('pengawas.laporan.index')->withErrors(['selfie_photo' => 'Foto tidak valid.'])->withInput();
        }

        ob_start();
        imagejpeg($image, null, 85);
        $jpegBytes = ob_get_clean();
        imagedestroy($image);

        if ($jpegBytes === false || strlen($jpegBytes) === 0) {
            return redirect()->route('pengawas.laporan.index')->withErrors(['selfie_photo' => 'Foto tidak dapat diproses.'])->withInput();
        }

        // Hash dihitung SEBELUM watermark.
        $photoHash = hash('sha256', $jpegBytes);

        // Anti-replay: photo_hash sudah pernah dipakai?
        if (Laporan::where('photo_hash', $photoHash)->exists()) {
            return redirect()->route('pengawas.laporan.index')->withErrors(['selfie_photo' => 'Foto ini sudah pernah dipakai untuk laporan lain.'])->withInput();
        }

        // Reverse geocode via Nominatim (luar transaksi DB, timeout 3 dtk).
        // Gagalan tidak gagalkan laporan: address = null.
        $address = null;
        try {
            $response = Http::timeout(3)->withHeaders([
                'User-Agent' => 'Genta/1.0 (contact: admin@example.com)',
            ])->get(config('geotag.nominatim_url'), [
                'lat' => $latitude,
                'lon' => $longitude,
                'format' => 'jsonv2',
                'zoom' => 18,
                'accept-language' => 'id',
            ]);
            if ($response->successful() && is_array($nominatim = $response->json())) {
                $address = $nominatim['display_name'] ?? null;
            }
        } catch (\Throwable $e) {
            $address = null;
        }
        if ($address !== null) {
            $address = trim((string) $address);
            if (strlen($address) > 500) {
                $address = substr($address, 0, 500);
            }
        }

        $radius = (int) ($dapur->geofence_radius_m ?? config('geotag.default_radius_m'));

        $hasil = array_values($validated['hasil']);
        $status = Laporan::statusFromHasil($hasil);

        // Simpan ke dalam transaksi (create laporan + file + tutup status lama).
        try {
            return DB::transaction(function () use ($user, $dapur, $validated, $hasil, $status, $latitude, $longitude, $accuracy, $capturedAt, $isMock, $distanceM, $address, $photoHash, $jpegBytes) {
                Dapur::whereKey($validated['dapur_id'])->lockForUpdate()->first();
                User::whereKey($user->id)->lockForUpdate()->first();

                // Cek duplikat photo_hash lagi di dalam transaksi (race guard;
                // unique index di DB adalah jaminan akhir).
                $existingHash = Laporan::where('photo_hash', $photoHash)->first();
                if ($existingHash) {
                    throw ValidationException::withMessages([
                        'selfie_photo' => 'Foto ini sudah pernah dipakai untuk laporan lain.',
                    ]);
                }

                // shortcut: baris check-in geofence tidak punya indikator, jadi tidak dihitung
                // sebagai laporan; upgrade ke tabel absensi bila kehadiran perlu diaudit.
                $laporanHariIni = Laporan::whereDate('created_at', today())
                    ->whereNotNull('kebersihan_sanitasi');

                if ((clone $laporanHariIni)->where('dapur_id', $validated['dapur_id'])->exists()) {
                    return redirect()->route('pengawas.laporan.index')->withInput()->with('status', 'Dapur ini sudah dilaporkan hari ini.');
                }

                $dapurDilaporkan = (clone $laporanHariIni)
                    ->where('created_by', $user->id)
                    ->distinct()
                    ->count('dapur_id');

                if ($dapurDilaporkan >= 5) {
                    return redirect()->route('pengawas.laporan.index')->withInput()->with('status', 'Maksimal 5 dapur per hari per pengawas.');
                }

                // Watermark server-side pada JPEG hasil re-encode.
                $watermarkedBytes = $this->watermarkSelfie(
                    $jpegBytes,
                    $latitude,
                    $longitude,
                    $accuracy,
                    $distanceM,
                    $dapur->nama,
                    $address,
                    Carbon::now('Asia/Jakarta')
                );

                $filename = 'laporan-selfies/'.uniqid('lpr_', true).'.jpg';

                // Simpan ke disk PRIVAT (local), bukan public (keamanan foto).
                Storage::disk('local')->put($filename, $watermarkedBytes);

                $laporan = Laporan::create([
                    'dapur_id' => $validated['dapur_id'],
                    'status' => $status,
                    'catatan' => $validated['catatan'] ?? null,
                    'selfie_photo' => $filename,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'address' => $address,
                    'gps_accuracy_m' => $accuracy,
                    'gps_captured_at' => $capturedAt,
                    'is_mock_location' => $isMock,
                    'distance_m' => $distanceM,
                    'photo_hash' => $photoHash,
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
        } catch (ValidationException $e) {
            return redirect()->route('pengawas.laporan.index')->withErrors($e->validator->errors())->withInput();
        } catch (QueryException $e) {
            // Unique index photo_hash melindungi race condition; sapu rapi sebagai
            // error validasi agar tidak bocor detail DB ke klien.
            if (str_contains($e->getMessage(), 'photo_hash')) {
                return redirect()->route('pengawas.laporan.index')->withErrors(['selfie_photo' => 'Foto ini sudah pernah dipakai untuk laporan lain.'])->withInput();
            }
            throw $e;
        }
    }

    /**
     * Tampilkan foto selfie laporan dari disk privat (transisi: fallback public untuk
     * file lama). Hanya pemilik/berhak via LaporanPolicy::view.
     *
     * @return Response
     */
    public function photo(string $laporan)
    {
        $model = Laporan::findOrFail($laporan);

        $this->authorize('view', $model);

        $path = $model->selfie_photo;
        if ($path === null || $path === '') {
            abort(404);
        }

        $disk = null;
        $resolvedPath = null;

        if (Storage::disk('local')->exists($path)) {
            $disk = 'local';
            $resolvedPath = $path;
        } elseif (Storage::disk('public')->exists($path)) {
            // Fallback transisi untuk file lama yang masih di disk public.
            $disk = 'public';
            $resolvedPath = $path;
        }

        if ($resolvedPath === null) {
            abort(404);
        }

        $mime = Storage::disk($disk)->mimeType($resolvedPath);
        $contents = Storage::disk($disk)->get($resolvedPath);

        return response($contents, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Tambah watermark server-side (bar teks di bawah JPEG) tanpa fetch tile OSM.
     *
     * @param  string  $jpegBytes  JPEG hasil re-encode (belum diberi watermark)
     * @param  string|null  $address  Alamat hasil reverse geocode (null → "-" di teks). Address yang terlalu panjang untuk muat dipotong dengan akhiran "..." agar segmen verifikasi (tanggal, nama dapur) selalu terlihat; cap 500 char di DB tidak berubah.
     * @return string Bytes JPEG sudah diberi watermark
     */
    private function watermarkSelfie(
        string $jpegBytes,
        float $latitude,
        float $longitude,
        float $accuracyMeter,
        float $distanceMeter,
        string $dapurName,
        ?string $address,
        Carbon $waktu
    ): string {
        $source = imagecreatefromstring($jpegBytes);
        if ($source === false) {
            return $jpegBytes;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $barHeight = 44;
        $newHeight = $height + $barHeight;

        $watermarked = imagecreatetruecolor($width, $newHeight);
        imagealphablending($watermarked, true);
        imagesavealpha($watermarked, true);

        imagecopy($watermarked, $source, 0, 0, 0, 0, $width, $height);

        // Bar semi-transparan di bagian bawah.
        $barColor = imagecolorallocatealpha($watermarked, 0, 0, 0, 70);
        imagefilledrectangle($watermarked, 0, $height, $width, $newHeight, $barColor);

        $textColor = imagecolorallocate($watermarked, 255, 255, 255);

        $format = 'Terverifikasi server | %s | %s,%s | akurasi %.0f m | jarak %.0f m | %s | %s';
        $latStr = number_format($latitude, 6);
        $lngStr = number_format($longitude, 6);
        $waktuStr = $waktu->format('d M Y H:i');
        $dapurDisplay = htmlspecialchars_decode($dapurName, ENT_QUOTES);
        $alamat = $address !== null && $address !== '' ? $address : '-';

        // Panjang skeleton = semua segmen KECUALI karakter alamat (prefix,
        // separator, koordinat, akurasi, jarak, tanggal, nama dapur). Dipakai
        // menghitung budget alamat supaya seluruh teks selalu muat dalam lebar.
        $fixedLen = strlen(sprintf(
            $format,
            '',
            $latStr,
            $lngStr,
            $accuracyMeter,
            $distanceMeter,
            $waktuStr,
            $dapurDisplay
        ));

        $marginLeft = 10;
        $marginRight = 10;
        $availablePx = $width - $marginLeft - $marginRight;
        $font = 2;

        // Edge ekstrem: bila skeleton (tanpa alamat) pun lebih lebar dari gambar,
        // turunkan ke font built-in terkecil (font 1, lebar 5px). Bila tetap tidak
        // muat, biarkan overflow (perilaku pra-fix) — disebut di laporan handoff.
        if ($fixedLen * imagefontwidth($font) > $availablePx) {
            $font = 1;
        }

        // BATASI HANYA segmen alamat agar teks selalu muat: sisakan ruang untuk
        // skeleton, lalu potong alamat dengan akhiran '...' (tiga titik ASCII —
        // font GD built-in ASCII-only, jangan pakai ellipsis Unicode "…"). Segmen
        // lain (tanggal, nama dapur, koordinat, akurasi, jarak) selalu utuh.
        $availableChars = intdiv($availablePx, imagefontwidth($font));
        $alamatBudget = $availableChars - $fixedLen;
        if ($alamatBudget >= 1 && strlen($alamat) > $alamatBudget) {
            $alamat = substr($alamat, 0, max(1, $alamatBudget - 3)).'...';
        }

        $text = sprintf($format, $alamat, $latStr, $lngStr, $accuracyMeter, $distanceMeter, $waktuStr, $dapurDisplay);

        imagestring($watermarked, $font, 10, $height + 10, $text, $textColor);

        ob_start();
        imagejpeg($watermarked, null, 85);
        $bytes = ob_get_clean();
        imagedestroy($source);
        imagedestroy($watermarked);

        return $bytes === false ? $jpegBytes : $bytes;
    }

    public function show(string $laporan)
    {
        $laporan = Laporan::with(['dapur', 'createdBy'])->findOrFail($laporan);

        // Pengawas hanya boleh lihat laporan buatan sendiri (aturan di LaporanPolicy).
        $this->authorize('view', $laporan);

        $user = auth()->user();

        if ($user->isPengawas()) {
            return view('pengawas.laporan.show', compact('laporan'));
        }

        $prefix = $this->roleViewFolder();

        return view("{$prefix}.laporan.show", compact('laporan'))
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
