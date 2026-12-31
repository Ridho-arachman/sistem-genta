<?php

namespace App\Http\Controllers;

use App\Models\Cctv;
use App\Models\Dapur;
use App\Services\MultiSheetXlsxExport;
use Illuminate\Http\Request;

class DapurController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if (! $user->hasRole(['admin', 'pimpinan', 'pengawas', 'kepala_dapur'])) {
            abort(403);
        }

        $query = Dapur::forUser($user)
            ->with(['pengawas', 'kepalaDapur'])
            ->withCount('cctvs')
            ->withCount(['cctvs as cctvs_online_count' => fn ($q) => $q->where('status', 'online')]);

        // Filter by wilayah (admin only); tiap field dikirim terpisah via query string.
        if ($user->isAdmin()) {
            $query->when(request('provinsi'), fn ($q, $v) => $q->where('provinsi', $v));
            $query->when(request('kabupaten_kota'), fn ($q, $v) => $q->where('kabupaten_kota', $v));
            $query->when(request('kecamatan'), fn ($q, $v) => $q->where('kecamatan', $v));
        }

        $dapurs = $query->latest()->paginate(10);

        // Kepala dapur punya 1 dapur saja: redirect ke halaman detail agar
        // tidak membuka halaman daftar yang cuma 1 item (tanpa pencarian/filter).
        if ($user->isKepalaDapur() && $dapurs->total() === 1) {
            return redirect()->route('kepala-dapur.dapurs.show', $dapurs->first()->id);
        }

        // Prepare dapur data for Alpine.js component (dipakai admin & role read-only yang share view ini)
        $dapurData = $dapurs->getCollection()->map(function ($d) {
            $pengawas = $d->pengawas->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->toArray();
            $kepala = $d->kepalaDapur ? ['id' => $d->kepalaDapur->id, 'name' => $d->kepalaDapur->name] : null;
            $totalCctvs = $d->cctvs_count ?? 0;
            $onlineCctvs = $d->cctvs_online_count ?? 0;
            $progress = $d->progress;

            // Build wilayahPengawas string
            $wilayahPengawas = $d->wilayah ?? '—';
            if ($d->pengawas->count() > 0) {
                $wilayahPengawas .= ' · Pengawas: '.$d->pengawas->first()->name;
            }

            return [
                'id' => $d->id,
                'nama' => $d->nama,
                'kecamatan' => $d->kecamatan,
                'kabupaten_kota' => $d->kabupaten_kota,
                'provinsi' => $d->provinsi,
                'wilayahPengawas' => $wilayahPengawas,
                'alamat' => $d->alamat,
                'pengawas' => $pengawas,
                'kepalaDapur' => $kepala,
                'cctvs_count_total' => $totalCctvs,
                'cctvs_count_online' => $onlineCctvs,
                'progress' => $progress,
                'status' => $d->status_label,
                'statusClass' => $d->status_badge,
            ];
        })->toArray();

        // Dropdown kabupaten/kota/kecamatan dari satu sumber: config('banten.*')
        $allKecamatanMap = collect(config('banten.kabupaten_kota'))->mapWithKeys(fn ($kab) => [
            $kab => collect(config('banten.kecamatan')[$kab] ?? [])->values(),
        ]);

        $filterOptions = [];
        if ($user->isAdmin()) {
            $filterOptions = [
                'provinsi' => collect([config('banten.provinsi')]),
                'kabupaten_kota' => collect(config('banten.kabupaten_kota'))->sort()->values(),
                'kecamatan' => $allKecamatanMap->flatten()->unique()->sort()->values(),
            ];
        }

        // Pimpinan punya folder view sendiri; kepala dapur (fallback multi-dapur) tetap memakai tampilan admin.
        return view($this->roleViewFolder().'.dapurs.index', compact('dapurs', 'dapurData', 'filterOptions', 'allKecamatanMap'));
    }

    public function create()
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'Akses hanya untuk admin.');
        }

        $kecamatanMapping = config('banten.kecamatan');

        return view('admin.dapurs.create', compact('kecamatanMapping'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'map_embed_url' => ['nullable', 'url', 'max:2000'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten_kota' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_radius_m' => ['required', 'integer', 'between:20,1000'],
        ]);

        // Kabupaten/kota harus ada di daftar wilayah Banten (sumber: config('banten.*'))
        if (! in_array($validated['kabupaten_kota'], config('banten.kabupaten_kota'), true)) {
            return back()->withErrors(['kabupaten_kota' => 'Kabupaten/Kota harus di wilayah Banten.'])->withInput();
        }

        $validated['provinsi'] = config('banten.provinsi');

        Dapur::create($validated);

        return redirect()->route('admin.dapurs.index')->with('status', 'Dapur berhasil ditambahkan.');
    }

    public function show(Dapur $dapur)
    {
        $user = auth()->user();

        if (! $user->hasRole(['admin', 'pimpinan', 'pengawas', 'kepala_dapur'])) {
            abort(403);
        }

        // Check if user can access this specific dapur
        if (! $user->canAccessDapur($dapur->id)) {
            abort(403);
        }

        $dapur->load(['cctvs', 'pengawas', 'kepalaDapur']);

        if ($user->isPengawas()) {
            return view('pengawas.dapurs.show', compact('dapur'));
        }

        // Kepala dapur: tampilan read-only dedicated.
        if ($user->isKepalaDapur()) {
            return view('kepala-dapur.dapurs.show', compact('dapur'));
        }

        // Pimpinan punya folder view sendiri; admin memakai folder admin.
        return view($this->roleViewFolder().'.dapurs.show', compact('dapur'));
    }

    public function edit(Dapur $dapur)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $kecamatanMapping = config('banten.kecamatan');

        return view('admin.dapurs.edit', compact('dapur', 'kecamatanMapping'));
    }

    public function update(Request $request, Dapur $dapur)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'map_embed_url' => ['nullable', 'url', 'max:2000'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten_kota' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_radius_m' => ['required', 'integer', 'between:20,1000'],
        ]);

        // Kabupaten/kota harus ada di daftar wilayah Banten (sumber: config('banten.*'))
        if (! in_array($validated['kabupaten_kota'], config('banten.kabupaten_kota'), true)) {
            return back()->withErrors(['kabupaten_kota' => 'Kabupaten/Kota harus di wilayah Banten.'])->withInput();
        }

        $validated['provinsi'] = config('banten.provinsi');

        $dapur->update($validated);

        return redirect()->route('admin.dapurs.index')->with('status', 'Dapur berhasil diperbarui.');
    }

    public function destroy(Dapur $dapur)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        // Soft delete dapur ikut menarik semua CCTV miliknya ke arsip.
        foreach ($dapur->cctvs->whereNull('deleted_at') as $cctv) {
            $cctv->delete();
        }

        $dapur->delete();

        return redirect()->route('admin.dapurs.index')->with('status', 'Dapur dan CCTV terkait berhasil diarsipkan.');
    }

    public function archive()
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $dapurs = Dapur::onlyTrashed()
            ->withCount(['cctvs as cctvs_count' => fn ($q) => $q->withTrashed()])
            ->withCount(['cctvs as cctvs_online_count' => fn ($q) => $q->withTrashed()->where('status', 'online')])
            ->latest()
            ->paginate(10);

        // Data untuk filter client-side (komponen Alpine dapurList, sama dengan index).
        $dapurData = $dapurs->getCollection()->map(fn ($d) => [
            'id' => $d->id,
            'nama' => $d->nama,
            'alamat' => $d->alamat,
            'provinsi' => $d->provinsi,
            'kabupaten_kota' => $d->kabupaten_kota,
            'kecamatan' => $d->kecamatan,
            'wilayahPengawas' => $d->wilayah ?? '—',
            'deletedAt' => $d->deleted_at->format('d M Y H:i'),
            'restoreUrl' => route('admin.dapurs.restore', $d->id),
            'pengawas' => [],
            'kepalaDapur' => null,
        ])->toArray();

        $allKecamatanMap = collect(config('banten.kabupaten_kota'))->mapWithKeys(fn ($kab) => [
            $kab => collect(config('banten.kecamatan')[$kab] ?? [])->values(),
        ]);

        $filterOptions = [
            'kabupaten_kota' => collect(config('banten.kabupaten_kota'))->sort()->values(),
        ];

        return view('admin.dapurs.archive', compact('dapurs', 'dapurData', 'allKecamatanMap', 'filterOptions'));
    }

    public function export(Request $request)
    {
        $user = auth()->user();
        if (! $user || ! $user->hasRole(['admin', 'pimpinan'])) {
            abort(403);
        }

        $query = Dapur::forUser($user)->with(['pengawas', 'kepalaDapur'])->withCount('cctvs');

        // Export mengikuti filter wilayah yang sama dengan index.
        $query->when(request('provinsi'), fn ($q, $v) => $q->where('provinsi', $v));
        $query->when(request('kabupaten_kota'), fn ($q, $v) => $q->where('kabupaten_kota', $v));
        $query->when(request('kecamatan'), fn ($q, $v) => $q->where('kecamatan', $v));

        $dapurs = $query->get()->sortBy(fn ($d) => [
            $d->kabupaten_kota ?? '',
            $d->kecamatan ?? '',
            $d->nama,
        ]);
        $filename = 'data-dapur-'.now()->format('Ymd_His');
        $format = $request->get('format', 'xlsx');

        // Group by Kabupaten/Kota -> Kecamatan -> daftar dapur
        $grouped = [];
        foreach ($dapurs as $dapur) {
            $kab = $dapur->kabupaten_kota ?? '-';
            $kec = $dapur->kecamatan ?? '-';
            $grouped[$kab][$kec][] = $dapur;
        }

        if ($format === 'pdf') {
            return view('admin.dapurs.print', compact('grouped', 'filename'));
        }

        // Excel: satu sheet per Kabupaten/Kota, header Kecamatan, baris = dapur
        $columns = ['Nama', 'Kelurahan', 'Alamat', 'Kepala Dapur', 'Jumlah Pengawas', 'Jumlah CCTV'];
        $sheetList = [];
        foreach ($grouped as $kab => $kecamatans) {
            $sheetGroup = ['name' => $kab, 'groups' => []];
            foreach ($kecamatans as $kec => $dapurList) {
                $rows = [];
                foreach ($dapurList as $dapur) {
                    $rows[] = [
                        'values' => [
                            $dapur->nama,
                            $dapur->kelurahan ?? '-',
                            $dapur->alamat ?? '-',
                            $dapur->kepalaDapur->name ?? '-',
                            (string) $dapur->pengawas->count(),
                            (string) $dapur->cctvs_count,
                        ],
                        'style' => null,
                    ];
                }
                $sheetGroup['groups'][] = ['name' => $kec, 'rows' => $rows];
            }
            $sheetList[] = $sheetGroup;
        }

        $xlsx = MultiSheetXlsxExport::generate($sheetList, $filename.'.xlsx', $columns);

        return response($xlsx)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}.xlsx\"");
    }

    public function restore(Request $request, $id)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $dapur = Dapur::withTrashed()->findOrFail($id);

        $deletedAt = $dapur->deleted_at;

        // ID CCTV yang ikut ter-arsip saat dapur dihapus (deleted_at dekat dengan dapur).
        // CCTV yang diarsip manual lebih lama tidak ikut dipulihkan.
        $cctvIds = Cctv::onlyTrashed()
            ->where('dapur_id', $dapur->id)
            ->where('deleted_at', '>=', $deletedAt->copy()->subMinutes(5))
            ->pluck('id');

        $dapur->restore();

        Cctv::onlyTrashed()
            ->where('dapur_id', $dapur->id)
            ->where('deleted_at', '>=', $deletedAt->copy()->subMinutes(5))
            ->restore();

        // Kamera baru pulih belum tentu siap streaming; tandai offline dan reset
        // waktu cek agar health check berikutnya mengevaluasi ulang.
        // Kamera maintenance disengaja (diatur sengaja oleh admin).
        Cctv::whereIn('id', $cctvIds)
            ->where('status', '!=', 'maintenance')
            ->update(['status' => 'offline', 'last_checked_at' => null]);

        return redirect()->route('admin.dapurs.archive')->with('status', 'Dapur berhasil dipulihkan.');
    }
}
