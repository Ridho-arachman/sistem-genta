<?php

namespace App\Http\Controllers;

use App\Jobs\CctvAlertJob;
use App\Jobs\CctvHealthCheckJob;
use App\Models\Cctv;
use App\Models\Dapur;
use App\Services\MediaMtxClient;
use App\Services\MultiSheetXlsxExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CctvController extends Controller
{
    public function __construct(protected MediaMtxClient $mediaMtx) {}

    public function index(Request $request)
    {
        $user = auth()->user();

        if (! $user->hasRole(['admin', 'pimpinan', 'kepala_dapur', 'pengawas'])) {
            abort(403);
        }

        $provinsi = $request->query('provinsi', 'Banten');

        // Get accessible dapur IDs for the user
        $dapurIds = $user->getAccessibleDapurIds();

        // Get distinct options for dropdowns (semua kabupaten/kota dari config; kecamatan yang punya dapur)
        $kabupatenKotas = config('banten.kabupaten_kota');

        $kecamatans = Dapur::whereIn('id', $dapurIds)
            ->where('provinsi', $provinsi)
            ->whereNotNull('kecamatan')
            ->distinct()
            ->pluck('kecamatan', 'kecamatan')
            ->sort();

        // Query CCTV accessible (pencarian, status, dan dapur tetap difilter di client via Alpine).
        $query = Cctv::with('dapur')->whereIn('dapur_id', $dapurIds)
            ->orderBy('dapur_id')->orderBy('camera_number');

        // Kepala dapur: tampilan read-only dedicated, hanya CCTV dapur sendiri,
        // 2 kamera per halaman agar tidak banyak stream aktif sekaligus di HP.
        if (auth()->user()->isKepalaDapur()) {
            $cctvs = $query->paginate(2)->withQueryString();

            return view('kepala-dapur.cctvs.index', compact('cctvs', 'dapurIds'));
        }

        // Filter wilayah (admin & pimpinan); tiap field dikirim terpisah via query string.
        if ($user->isAdmin() || $user->isPimpinan()) {
            $query->when(request()->filled('provinsi'), fn ($q) => $q->whereHas('dapur', fn ($d) => $d->where('provinsi', request('provinsi'))));
            $query->when(request()->filled('kabupaten_kota'), fn ($q) => $q->whereHas('dapur', fn ($d) => $d->where('kabupaten_kota', request('kabupaten_kota'))));
            $query->when(request()->filled('kecamatan'), fn ($q) => $q->whereHas('dapur', fn ($d) => $d->where('kecamatan', request('kecamatan'))));
        }

        $cctvs = $query->get();

        return view($this->roleViewFolder().'.cctvs.index', compact('cctvs', 'kabupatenKotas', 'kecamatans', 'provinsi'));
    }

    public function create()
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'Hanya admin yang bisa menambah CCTV.');
        }

        $dapurs = Dapur::all();
        $kabupatenKota = config('banten.kabupaten_kota');

        return view('admin.cctvs.create', compact('dapurs', 'kabupatenKota'));
    }

    public function store(Request $request)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'dapur_id' => ['required', 'exists:dapurs,id'],
            'nama' => ['required', 'string', 'max:255'],
            'rtsp_url' => ['nullable', 'string', 'max:500', 'starts_with:rtsp://,rtsps://'],
            'status' => ['required', 'in:online,offline,maintenance'],
            'section' => ['nullable', 'string', 'max:255'],
            'camera_number' => ['nullable', 'integer', 'min:1', 'max:8'],
        ]);

        $dapurId = $validated['dapur_id'];

        if (Cctv::withoutGlobalScopes()->where('dapur_id', $dapurId)->whereNull('deleted_at')->count() >= 8) {
            return back()->withErrors(['dapur_id' => 'Maksimal 8 kamera CCTV per dapur.'])->withInput();
        }

        $cctv = Cctv::create($validated);
        $this->syncStreamPath($cctv);
        // Sumber butuh waktu mulai; cek khusus kamera ini setelah path siap.
        CctvHealthCheckJob::dispatch(
            $cctv->dapur_id,
            $cctv->id,
            Log::sharedContext()['correlation_id'] ?? null
        )->delay(now()->addSeconds(5));

        return redirect()->route('admin.cctvs.index')->with('status', 'CCTV berhasil ditambahkan.');
    }

    public function show(Cctv $cctv)
    {
        $user = auth()->user();

        if (! $user->hasRole(['admin', 'pimpinan', 'kepala_dapur', 'pengawas'])) {
            abort(403);
        }

        if (! $user->canAccessDapur($cctv->dapur_id)) {
            abort(403);
        }

        $cctv->load(['dapur', 'anomalyReports.admin']);

        // Kepala dapur: tampilan read-only dedicated.
        if (auth()->user()->isKepalaDapur()) {
            return view('kepala-dapur.cctvs.show', compact('cctv'));
        }

        return view($this->roleViewFolder().'.cctvs.show', compact('cctv'));
    }

    public function edit(Cctv $cctv)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $dapurs = Dapur::all();
        $kabupatenKota = config('banten.kabupaten_kota');

        return view('admin.cctvs.edit', compact('cctv', 'dapurs', 'kabupatenKota'));
    }

    public function update(Request $request, Cctv $cctv)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $validated = $request->validate([
            'dapur_id' => ['required', 'exists:dapurs,id'],
            'nama' => ['required', 'string', 'max:255'],
            'rtsp_url' => ['nullable', 'string', 'max:500', 'starts_with:rtsp://,rtsps://'],
            'status' => ['required', 'in:online,offline,maintenance'],
            'section' => ['nullable', 'string', 'max:255'],
            'camera_number' => ['nullable', 'integer', 'min:1', 'max:8'],
        ]);

        $oldStatus = $cctv->status;

        if ($validated['dapur_id'] !== $cctv->dapur_id
            && Cctv::withoutGlobalScopes()->where('dapur_id', $validated['dapur_id'])->whereNull('deleted_at')->count() >= 8) {
            return back()->withErrors(['dapur_id' => 'Maksimal 8 kamera CCTV per dapur.'])->withInput();
        }

        $cctv->update($validated);
        $this->syncStreamPath($cctv);
        // Path baru butuh waktu mulai; cek langsung sering salah tandai offline.
        CctvHealthCheckJob::dispatch(
            $cctv->dapur_id,
            $cctv->id,
            Log::sharedContext()['correlation_id'] ?? null
        )->delay(now()->addSeconds(5));

        if ($oldStatus !== $cctv->status && in_array($cctv->status, ['offline', 'maintenance'])) {
            CctvAlertJob::dispatch(
                $cctv->id,
                $cctv->status,
                true,
                Log::sharedContext()['correlation_id'] ?? null
            );
        }

        return redirect()->route('admin.cctvs.index')->with('status', 'CCTV berhasil diperbarui.');
    }

    public function destroy(Cctv $cctv)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        // Soft delete: jangan hapus path MediaMTX, biar bisa dipulihkan.
        $cctv->delete();

        return redirect()->route('admin.cctvs.index')->with('status', 'CCTV berhasil dihapus (arsip).');
    }

    public function archive(Request $request)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $query = Cctv::onlyTrashed()->with('dapur');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama', 'like', "%{$request->search}%")
                    ->orWhere('rtsp_url', 'like', "%{$request->search}%");
            });
        }

        $cctvs = $query->latest()->paginate(15)->withQueryString();

        return view('admin.cctvs.archive', compact('cctvs'));
    }

    public function export(Request $request)
    {
        $user = auth()->user();
        if (! $user || ! $user->hasRole(['admin', 'pimpinan'])) {
            abort(403);
        }

        $query = Cctv::whereIn('dapur_id', $user->getAccessibleDapurIds())->with('dapur');

        // Export mengikuti filter wilayah dapur (sama dengan dropdown filter index).
        $query->when(request('kabupaten_kota'), fn ($q, $v) => $q->whereHas('dapur', fn ($d) => $d->where('kabupaten_kota', $v)));
        $query->when(request('kecamatan'), fn ($q, $v) => $q->whereHas('dapur', fn ($d) => $d->where('kecamatan', $v)));

        $cctvs = $query->latest()->get();
        $filename = 'data-cctv-'.now()->format('Ymd_His');
        $format = $request->get('format', 'xlsx');
        $header = ['Nama', 'Dapur', 'Area', 'Nomor Kamera', 'Status', 'Stream Key', 'Terakhir Dicek'];
        $rows = $cctvs->map(fn ($c) => [
            $c->nama,
            $c->dapur->nama ?? '-',
            $c->section ?? '-',
            (string) ($c->camera_number ?? '-'),
            $c->status,
            $c->stream_key ?? '-',
            optional($c->last_checked_at)->format('Y-m-d H:i:s') ?? '-',
        ]);

        if ($format === 'pdf') {
            // Group CCTV by Kabupaten/Kota -> Kecamatan -> Dapur for PDF report
            $grouped = [];
            foreach ($cctvs as $cctv) {
                $dapur = $cctv->dapur;
                $kab = $dapur->kabupaten_kota ?? '-';
                $kec = $dapur->kecamatan ?? '-';
                $dapurNama = $dapur->nama ?? '-';

                if (! isset($grouped[$kab])) {
                    $grouped[$kab] = [];
                }
                if (! isset($grouped[$kab][$kec])) {
                    $grouped[$kab][$kec] = [];
                }
                if (! isset($grouped[$kab][$kec][$dapurNama])) {
                    $grouped[$kab][$kec][$dapurNama] = [];
                }
                $grouped[$kab][$kec][$dapurNama][] = $cctv;
            }

            return view('admin.cctvs.print', compact('grouped', 'filename'));
        }

        // Excel: one sheet per Kabupaten/Kota, grouped by Kecamatan -> Dapur
        $sheetGroups = [];
        foreach ($cctvs as $cctv) {
            $dapur = $cctv->dapur;
            $kab = $dapur->kabupaten_kota ?? '-';
            $kec = $dapur->kecamatan ?? '-';
            $dapurNama = $dapur->nama ?? '-';

            if (! isset($sheetGroups[$kab])) {
                $sheetGroups[$kab] = ['name' => $kab, 'groups' => []];
            }
            if (! isset($sheetGroups[$kab]['groups'][$kec])) {
                $sheetGroups[$kab]['groups'][$kec] = ['name' => $kec, 'groups' => []];
            }
            if (! isset($sheetGroups[$kab]['groups'][$kec]['groups'][$dapurNama])) {
                $sheetGroups[$kab]['groups'][$kec]['groups'][$dapurNama] = ['name' => $dapurNama, 'rows' => []];
            }

            $sheetGroups[$kab]['groups'][$kec]['groups'][$dapurNama]['rows'][] = [
                'values' => [
                    $cctv->section ?? '-',
                    (string) ($cctv->camera_number ?? '-'),
                    $cctv->status,
                    $cctv->stream_key ?? '-',
                    optional($cctv->last_checked_at)->format('d/m/Y H:i:s') ?? '-',
                ],
            ];
        }

        // Flatten sheetGroups to indexed array
        $sheetList = array_values($sheetGroups);

        $xlsx = MultiSheetXlsxExport::generate($sheetList, $filename.'.xlsx');

        return response($xlsx)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}.xlsx\"");
    }

    public function restore(Request $request, $id)
    {
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }

        $cctv = Cctv::withTrashed()->findOrFail($id);

        // CCTV hanya bisa dipulihkan jika dapur induknya tidak diarsipkan.
        if (Dapur::withoutGlobalScopes()->find($cctv->dapur_id)?->trashed()) {
            return redirect()->route('admin.cctvs.archive')
                ->withErrors(['cctv' => 'Dapur induk masih diarsipkan. Pulihkan dapur terlebih dahulu.']);
        }

        // CCTV tidak bisa dipulihkan jika dapur sudah mencapai batas 8 kamera aktif.
        if (Cctv::withoutGlobalScopes()->where('dapur_id', $cctv->dapur_id)->whereNull('deleted_at')->count() >= 8) {
            return redirect()->route('admin.cctvs.archive')
                ->withErrors(['cctv' => 'Maksimal 8 kamera CCTV per dapur.']);
        }

        $cctv->restore();

        // Kamera baru pulih belum tentu siap streaming; tandai offline dan reset
        // waktu cek agar health check berikutnya mengevaluasi ulang.
        // Kamera maintenance disengaja (diatur sengaja oleh admin).
        if ($cctv->status !== 'maintenance') {
            $cctv->update(['status' => 'offline', 'last_checked_at' => null]);
        }

        return redirect()->route('admin.cctvs.archive')->with('status', 'CCTV berhasil dipulihkan.');
    }

    /**
     * Sinkronkan path MediaMTX untuk kamera ini (mode pull kalau ada rtsp_url).
     */
    private function syncStreamPath(Cctv $cctv): void
    {
        if (! $cctv->stream_key) {
            return;
        }

        $this->mediaMtx->addPath($cctv->stream_key, $cctv->rtsp_url);
    }
}
