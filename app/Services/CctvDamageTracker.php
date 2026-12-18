<?php

namespace App\Services;

use App\Models\Cctv;
use App\Models\CctvAnomalyReport;
use Illuminate\Support\Facades\Log;

/**
 * Entri kerusakan otomatis (issue #152 tahap 3) — checklist tim hardware.
 *
 * Kamera yang terkonfirmasi offline (transisi state machine tahap 2) membuat
 * entri "terdeteksi otomatis" di laporan anomali CCTV; saat kamera pulih,
 * entri otomatis ditandai selesai (resolved_at). Notifikasi FCM bisa terlewat
 * atau ter-swipe — daftar entri inilah jaminan tidak ada kerusakan yang
 * lolos. Entri manual admin (auto_detected=false) tidak pernah disentuh.
 */
class CctvDamageTracker
{
    /**
     * Buat entri otomatis terbuka untuk kamera ini. Dedupe: satu kamera hanya
     * punya satu entri terbuka (episode kerusakan baru = entri baru setelah
     * entri sebelumnya resolved).
     */
    public function recordOffline(Cctv $cctv): CctvAnomalyReport
    {
        $open = $this->openQuery($cctv)->first();

        if ($open) {
            return $open;
        }

        $report = CctvAnomalyReport::create([
            'cctv_id' => $cctv->id,
            'admin_id' => null,
            'description' => sprintf(
                'Terdeteksi otomatis: kamera %s di %s terkonfirmasi offline (status CCTV). Menunggu perbaikan tim hardware.',
                $cctv->nama,
                $cctv->dapur?->nama ?? '-'
            ),
            'auto_detected' => true,
        ]);

        Log::info('Entri kerusakan CCTV otomatis dibuat', [
            'event' => 'cctv.damage_entry_opened',
            'anomaly_report_id' => $report->id,
            'cctv_id' => $cctv->id,
            'dapur_id' => $cctv->dapur_id,
        ]);

        return $report;
    }

    /**
     * Tandai semua entri terbuka kamera ini selesai (kamera pulih).
     * Return jumlah entri yang di-resolve.
     */
    public function resolveOffline(Cctv $cctv): int
    {
        $count = $this->openQuery($cctv)->update(['resolved_at' => now()]);

        if ($count > 0) {
            Log::info('Entri kerusakan CCTV otomatis diselesaikan (kamera pulih)', [
                'event' => 'cctv.damage_entry_resolved',
                'cctv_id' => $cctv->id,
                'dapur_id' => $cctv->dapur_id,
                'resolved' => $count,
            ]);
        }

        return $count;
    }

    private function openQuery(Cctv $cctv)
    {
        return CctvAnomalyReport::query()
            ->where('cctv_id', $cctv->id)
            ->where('auto_detected', true)
            ->whereNull('resolved_at');
    }
}
