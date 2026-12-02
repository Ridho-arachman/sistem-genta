<?php

namespace App\Http\Controllers;

use App\Exports\LaporanXlsxExport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Services\CsvExport;
use Illuminate\Http\Request;

class InspeksiController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        // Pengawas hanya lihat laporan inspeksi sendiri
        if ($user->isPengawas()) {
            $query = Laporan::where('created_by', $user->id)->with('dapur');
        } else {
            // Admin & Pimpinan lihat semua
            $query = Laporan::with('createdBy', 'dapur');
        }

        if ($request->filled('dapur_id')) {
            $query->where('dapur_id', $request->dapur_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $laporans = $query->latest()->paginate(15)->withQueryString();

        // Filter dapur untuk pengawas berdasarkan dapur_user pivot
        if ($user->isPengawas()) {
            $dapurs = Dapur::forUser($user)->get();
        } else {
            $dapurs = Dapur::all();
        }

        // Dapur yang dipilih dari parameter URL (untuk preselect di form inspeksi)
        $selectedDapurId = $request->query('dapur');

        if ($user->isPengawas()) {
            return view('pengawas.inspeksi.index', compact('laporans', 'dapurs', 'selectedDapurId'));
        }

        $prefix = match (true) {
            $user->isAdmin() => 'admin',
            $user->isPimpinan() => 'pimpinan',
            default => 'pengawas',
        };

        return view('admin.inspeksi.index', compact('laporans', 'dapurs'))
            ->with('indexRoute', "{$prefix}.inspeksi.index")
            ->with('exportRoute', "{$prefix}.inspeksi.export");
    }

    public function create(Request $request)
    {
        $this->authorize('create', Laporan::class);

        $user = auth()->user();

        // Filter dapur untuk pengawas berdasarkan dapur_user pivot
        $dapurs = $user->isPengawas()
            ? Dapur::forUser($user)->get()
            : Dapur::all();

        // Dapur yang dipilih dari parameter URL (untuk preselect di form inspeksi)
        $selectedDapurId = $request->query('dapur');

        return view('pengawas.inspeksi.index', compact('dapurs', 'selectedDapurId'));
    }

    public function export(Request $request)
    {
        $user = auth()->user();

        $query = Laporan::with('createdBy', 'dapur');

        if ($user->isPengawas()) {
            $query->where('created_by', $user->id);
        }

        if ($request->filled('dapur_id')) {
            $query->where('dapur_id', $request->dapur_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $laporans = $query->latest()->get();
        $filename = 'laporan-inspeksi-'.now()->format('Ymd_His');
        $format = $request->get('format', 'xlsx');

        if ($format === 'pdf') {
            // Group Laporan by Kabupaten/Kota -> Kecamatan -> Dapur for PDF report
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

            return view('admin.inspeksi.print', compact('grouped', 'filename'));
        }

        if ($format === 'xlsx') {
            $exporter = new LaporanXlsxExport(
                $request->start_date,
                $request->end_date,
                $request->dapur_id,
                $user->isPengawas() ? $user->id : null,
            );

            return response($exporter->generate())
                ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->header('Content-Disposition', "attachment; filename=\"{$filename}.xlsx\"");
        }

        // Default: CSV
        $csv = CsvExport::csv(
            ['Tanggal', 'Pengawas', 'Dapur', 'Status', 'Catatan', 'Latitude', 'Longitude'],
            $laporans->map(fn ($l) => [
                $l->created_at->format('Y-m-d H:i:s'),
                $l->createdBy->name ?? '-',
                $l->dapur->nama ?? '-',
                $l->status,
                $l->catatan ?? '-',
                (string) ($l->latitude ?? '-'),
                (string) ($l->longitude ?? '-'),
            ])
        );

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"{$filename}.csv\"");
    }
}
