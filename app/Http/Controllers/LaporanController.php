<?php

namespace App\Http\Controllers;

use App\Enums\HasilIndikator;
use App\Enums\LaporanStatus;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    public function index()
    {
        $laporans = Laporan::with(['dapur', 'createdBy'])->latest()->paginate(15);

        $badgeMap = [
            'diperiksa' => 'badge-success',
            'temuan' => 'badge-error',
            'tindak lanjut' => 'badge-warning',
            'selesai' => 'badge-success',
        ];

        $laporanRows = $laporans->map(function ($l) use ($badgeMap) {
            return [
                'id' => $l->id,
                'tanggal' => $l->created_at->format('d M Y'),
                'lokasi' => $l->dapur->nama ?? '-',
                'pengawas' => $l->createdBy->name ?? '-',
                'status' => ucfirst(str_replace('_', ' ', $l->status->value)),
                'badgeClass' => $badgeMap[$l->status->value] ?? 'badge-info',
                'date' => $l->created_at->format('Y-m-d'),
            ];
        })->toArray();

        return view('admin.laporan.index', compact('laporans', 'laporanRows'));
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

        return view('admin.laporan.show', compact('laporan'));
    }
}
