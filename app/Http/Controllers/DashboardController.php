<?php

namespace App\Http\Controllers;

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use App\Models\Dapur;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Arahkan /dashboard ke beranda per peran.
     * Pengguna web (admin & pimpinan) diarahkan ke portal modul sebagai
     * pintu masuk tunggal; pengguna mobile tetap ke dashboard per peran.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        return match (true) {
            $user->isAdmin() || $user->isPimpinan() => redirect()->route('portal'),
            $user->isMitra() => redirect()->route('mitra.dapurs.index'),
            $user->isDivisi() => redirect()->route('portal'),
            $user->isPengawas() => redirect()->route('pengawas.dashboard'),
            $user->isKepalaDapur() => redirect()->route('kepala-dapur.dashboard'),
            default => abort(403),
        };
    }

    public function pengawas(Request $request)
    {
        $user = $request->user();

        $dapurs = Dapur::forUser($user)
            ->withCount(['cctvs', 'cctvs as cctv_online_count' => fn ($q) => $q->where('status', 'online')])
            ->get();

        $stats = [
            'total_dapur' => $dapurs->count(),
            'total_cctv' => $dapurs->sum('cctvs_count'),
            'cctv_online' => $dapurs->sum('cctv_online_count'),
            'laporan_hari_ini' => Laporan::where('created_by', $user->id)->whereDate('created_at', today())->count(),
        ];

        return view('pengawas.dashboard', compact('dapurs', 'stats'));
    }

    public function pimpinan()
    {
        $stats = [
            'total_pengawas' => User::where('role', 'pengawas')->active()->count(),
            'total_pimpinan' => User::where('role', 'pimpinan')->active()->count(),
            'total_kepala_dapur' => User::where('role', 'kepala_dapur')->active()->count(),
            'total_dapur' => Dapur::count(),
            'total_cctv' => Cctv::count(),
            'cctv_online' => Cctv::where('status', 'online')->count(),
            'cctv_offline' => Cctv::where('status', 'offline')->count(),
            'cctv_maintenance' => Cctv::where('status', 'maintenance')->count(),
            'laporan_hari_ini' => Laporan::whereDate('created_at', today())->count(),
            'anomaly_reports_open' => CctvAnomalyReport::count(),
        ];

        $dapurs = Dapur::with('cctvs')->get();
        $recentLaporans = Laporan::with('createdBy', 'dapur')->latest()->limit(10)->get();

        return view('pimpinan.dashboard', compact('stats', 'dapurs', 'recentLaporans'));
    }

    public function kepalaDapur(Request $request)
    {
        $user = $request->user();
        $dapurs = Dapur::forUser($user)->with('cctvs')->get();

        $stats = [
            'total_dapur' => $dapurs->count(),
            'total_cctv' => $dapurs->sum(fn ($dapur) => $dapur->cctvs->count()),
            'cctv_online' => $dapurs->sum(fn ($dapur) => $dapur->cctvs->where('status', 'online')->count()),
            'cctv_offline' => $dapurs->sum(fn ($dapur) => $dapur->cctvs->where('status', 'offline')->count()),
            'cctv_maintenance' => $dapurs->sum(fn ($dapur) => $dapur->cctvs->where('status', 'maintenance')->count()),
        ];

        // Daftar kamera untuk live monitoring (flat dari semua dapur yang boleh diakses).
        $cameras = $dapurs->flatMap(fn ($dapur) => $dapur->cctvs->map(fn ($cctv) => [
            'id' => $cctv->id,
            'nama' => $cctv->nama ?? 'Kamera',
            'dapur' => $dapur->nama,
            'camera_number' => $cctv->camera_number,
            'status' => $cctv->status,
            'stream_url' => $cctv->stream_url,
            'web_rtc_url' => $cctv->web_rtc_url,
            'show_url' => route('kepala-dapur.cctvs.show', $cctv),
        ]))->values();

        return view('kepala-dapur.dashboard', compact('stats', 'cameras'));
    }
}
