<?php

namespace App\Http\Controllers;

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\User;
use App\Services\CsvExport;
use App\Services\FcmService;
use App\Services\SimpleXlsxExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CctvAnomalyReportController extends Controller
{
    public function __construct(protected FcmService $fcm) {}

    // Admin: Create anomaly report
    public function create(Request $request)
    {
        $this->authorize('create', CctvAnomalyReport::class);
        $cctvs = Cctv::with('dapur')->get()->map(fn (Cctv $cctv) => [
            'id' => (string) $cctv->id,
            'label' => $cctv->display_name,
            'dapur_name' => $cctv->dapur->nama,
            'dapur_id' => (string) $cctv->dapur->id,
            'kabupaten_kota' => $cctv->dapur->kabupaten_kota,
            'kecamatan' => $cctv->dapur->kecamatan,
        ])->values();
        $kabupatenKotas = collect(config('banten.kabupaten_kota'))->sort()->values();
        $dapurs = Cctv::with('dapur')->get()->pluck('dapur')->unique('id')->map(fn ($d) => [
            'id' => (string) $d->id,
            'nama' => $d->nama,
            'kecamatan' => $d->kecamatan,
            'kabupaten_kota' => $d->kabupaten_kota,
        ])->sortBy('nama')->values();

        // Kecamatan yang punya dapur per kabupaten (dari data aktual CCTV/dapur)
        $kecamatanByKabupaten = [];
        foreach ($dapurs as $d) {
            $kab = $d['kabupaten_kota'];
            $kec = $d['kecamatan'];
            if (! isset($kecamatanByKabupaten[$kab])) {
                $kecamatanByKabupaten[$kab] = [];
            }
            if (! in_array($kec, $kecamatanByKabupaten[$kab])) {
                $kecamatanByKabupaten[$kab][] = $kec;
            }
        }
        foreach ($kecamatanByKabupaten as $kab => &$kecs) {
            sort($kecs);
        }

        return view('admin.cctv-anomalies.create', [
            'cctvs' => $cctvs,
            'dapurs' => $dapurs,
            'kabupatenKotas' => $kabupatenKotas,
            'kecamatanByKabupaten' => $kecamatanByKabupaten,
            'cctvId' => $request->query('cctv_id'),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', CctvAnomalyReport::class);

        $validated = $request->validate([
            'cctv_id' => ['required', 'exists:cctvs,id'],
            'description' => ['required', 'string'],
        ]);

        return DB::transaction(function () use ($validated) {
            // Idempotensi: cegah laporan anomali ganda untuk CCTV+deskripsi
            // yang sama pada hari yang sama (double-click / retry admin).
            $existing = CctvAnomalyReport::where('cctv_id', $validated['cctv_id'])
                ->where('admin_id', auth()->id())
                ->where('description', $validated['description'])
                ->whereDate('created_at', today())
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return redirect()->route('admin.cctv-anomalies.index')
                    ->with('status', 'Laporan anomali untuk kamera ini sudah tersimpan hari ini.');
            }

            $anomaly = CctvAnomalyReport::create([
                'cctv_id' => $validated['cctv_id'],
                'admin_id' => auth()->id(),
                'description' => $validated['description'],
            ]);

            // Notify pimpinan
            $this->notifyPimpinan($anomaly);

            return redirect()->route('admin.cctv-anomalies.index')->with('status', 'Laporan anomali CCTV berhasil dibuat.');
        });
    }

    // All roles (read-only for pimpinan/kepala_dapur)
    public function index(Request $request)
    {
        $this->authorize('viewAny', CctvAnomalyReport::class);

        // Load semua anomali (filtering dilakukan di sisi client via Alpine, URL bersih)
        $anomalies = CctvAnomalyReport::with(['cctv.dapur', 'admin'])->latest()->get()->map(fn ($a) => [
            'id' => $a->id,
            'created_at' => $a->created_at->format('d/m/Y H:i'),
            'created_at_raw' => $a->created_at->toISOString(),
            'cctv' => [
                'id' => $a->cctv->id,
                'display_name' => $a->cctv->display_name,
                'dapur' => [
                    'id' => $a->cctv->dapur->id,
                    'nama' => $a->cctv->dapur->nama,
                    'kabupaten_kota' => $a->cctv->dapur->kabupaten_kota,
                    'kecamatan' => $a->cctv->dapur->kecamatan,
                ],
                'section' => $a->cctv->section,
                'camera_number' => $a->cctv->camera_number,
            ],
            'description' => $a->description,
            // Entri otomatis (deteksi sistem) tidak punya admin — null aman
            // untuk FE (badge "terdeteksi otomatis" ditangani delegasi FE).
            'admin' => $a->admin === null ? null : ['name' => $a->admin->name],
            'auto_detected' => (bool) $a->auto_detected,
            'resolved_at' => $a->resolved_at?->format('d/m/Y H:i'),
        ])->values();

        $cctvs = Cctv::with('dapur')->get();
        $kabupatenKotas = collect(config('banten.kabupaten_kota'))->sort()->values();
        $kecamatans = config('banten.kecamatan') ?? [];

        return view($this->roleViewFolder().'.cctv-anomalies.index', compact('anomalies', 'cctvs', 'kabupatenKotas', 'kecamatans'));
    }

    public function show(string $cctv_anomaly)
    {
        $anomaly = CctvAnomalyReport::with(['cctv.dapur', 'admin'])->findOrFail($cctv_anomaly);

        $this->authorize('view', $anomaly);

        return view($this->roleViewFolder().'.cctv-anomalies.show', compact('anomaly'));
    }

    // Export for admin/pimpinan
    public function export(Request $request)
    {
        $this->authorize('export', CctvAnomalyReport::class);

        $query = CctvAnomalyReport::with(['cctv.dapur', 'admin'])->latest();

        if ($request->filled('cctv_id')) {
            $query->where('cctv_id', $request->cctv_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $anomalies = $query->get();
        $filename = 'laporan-anomali-cctv-'.now()->format('Ymd_His');
        $format = $request->get('format', 'csv');

        if ($format === 'pdf') {
            return view('admin.cctv-anomalies.print', [
                'anomalies' => $anomalies,
                'startDate' => $request->start_date,
                'endDate' => $request->end_date,
                'filename' => $filename,
            ]);
        }

        $rows = $anomalies->map(fn ($a) => [
            $a->created_at->format('Y-m-d H:i:s'),
            $a->cctv->nama,
            $a->cctv->dapur->nama,
            $a->cctv->section ?? '-',
            $a->description,
            $a->admin?->name ?? 'Sistem (otomatis)',
        ]);
        $header = ['Tanggal', 'CCTV', 'Dapur', 'Area/Kamera', 'Deskripsi', 'Dilaporkan Oleh'];

        if ($format === 'xlsx') {
            $xlsx = SimpleXlsxExport::generate($header, $rows, 'Anomali CCTV');

            return response($xlsx)
                ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}.xlsx\"");
        }

        $csv = CsvExport::csv($header, $rows);

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}.csv\"");
    }

    private function notifyPimpinan(CctvAnomalyReport $anomaly)
    {
        $pimpinans = User::where('role', 'pimpinan')->get();

        foreach ($pimpinans as $pimpinan) {
            $this->fcm->sendToUser($pimpinan->id, [
                'title' => '🚨 Anomali CCTV Terdeteksi',
                'body' => "CCTV {$anomaly->cctv->display_name} di {$anomaly->cctv->dapur->nama}: {$anomaly->description}",
                'icon' => 'ic_stat_icon_config_sample',
                'color' => '#ef4444',
                'sound' => 'default',
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ], [
                'type' => 'cctv_anomaly',
                'anomaly_id' => $anomaly->id,
                'cctv_id' => $anomaly->cctv_id,
                'action_url' => "/cctv-anomalies/{$anomaly->id}",
            ]);
        }
    }
}
