<?php

namespace App\Services;

use App\Jobs\CctvDapurAlertJob;
use App\Models\Cctv;
use Illuminate\Support\Facades\Log;

/**
 * State machine status kamera (issue #153 tahap 2): status hanya bertransisi
 * setelah N sinyal kegagalan/kesuksesan berurutan, supaya sumber yang
 * berfluktuasi (flapping) tidak membanjiri alert. Sinyal datang dari tiga
 * trigger: rekonsiliasi (paths/list `available`), probe target (HLS/ffprobe),
 * dan webhook MediaMTX (runOnAvailable/runOnUnavailable).
 *
 * Kamera `maintenance` tidak pernah disentuh (status keputusan manual admin).
 *
 * Efek transisi (issue #152 tahap 3): offline terkonfirmasi → entri kerusakan
 * otomatis (checklist tim hardware) + alert agregat per dapur (satu
 * notifikasi, bukan N per kamera); pulih → entri otomatis diselesaikan.
 */
class CctvStatusService
{
    public function __construct(
        private readonly CctvDamageTracker $damageTracker,
    ) {}

    /**
     * Terapkan sinyal sukses. Return status baru bila bertransisi, null bila tidak.
     */
    public function applySuccess(Cctv $cctv, string $trigger): ?string
    {
        if ($cctv->status === 'maintenance') {
            return null;
        }

        $cctv->failure_strikes = 0;
        $cctv->last_checked_at = now();

        if ($cctv->status === 'online') {
            $cctv->recovery_strikes = 0;
            $cctv->saveQuietly();

            return null;
        }

        $cctv->recovery_strikes += 1;
        $threshold = (int) config('cctv.flapping.recovery_threshold', 1);
        $transitioned = false;

        if ($cctv->recovery_strikes >= $threshold) {
            $cctv->status = 'online';
            $cctv->status_changed_at = now();
            $cctv->recovery_strikes = 0;
            $transitioned = true;
        }

        $cctv->saveQuietly();

        if ($transitioned) {
            Log::info('Status CCTV bertransisi ke online', [
                'event' => 'cctv.status_changed',
                'cctv_id' => $cctv->id,
                'from' => 'offline',
                'to' => 'online',
                'trigger' => $trigger,
                'stream_key' => $cctv->stream_key,
            ]);

            // Entri kerusakan otomatis ditutup (checklist hardware).
            $this->damageTracker->resolveOffline($cctv);
        }

        return $transitioned ? 'online' : null;
    }

    /**
     * Terapkan sinyal gagal. Return status baru bila bertransisi, null bila tidak.
     */
    public function applyFailure(Cctv $cctv, string $trigger): ?string
    {
        if ($cctv->status === 'maintenance') {
            return null;
        }

        $cctv->recovery_strikes = 0;
        $cctv->last_checked_at = now();

        if ($cctv->status === 'offline') {
            // Sudah offline: strike tidak ditambah lagi (transisi + alert hanya sekali).
            $cctv->saveQuietly();

            return null;
        }

        $threshold = (int) config('cctv.flapping.failure_threshold', 3);

        if ($cctv->failure_strikes < $threshold) {
            $cctv->failure_strikes += 1;
        }

        $transitioned = false;

        if ($cctv->failure_strikes >= $threshold) {
            $cctv->status = 'offline';
            $cctv->status_changed_at = now();
            $transitioned = true;
        }

        $cctv->saveQuietly();

        if ($transitioned) {
            Log::info('Status CCTV bertransisi ke offline', [
                'event' => 'cctv.status_changed',
                'cctv_id' => $cctv->id,
                'from' => 'online',
                'to' => 'offline',
                'trigger' => $trigger,
                'stream_key' => $cctv->stream_key,
            ]);

            // Entri kerusakan otomatis (checklist tim hardware) — jaminan
            // kerusakan tidak hilang meski notifikasi terlewat.
            $this->damageTracker->recordOffline($cctv);

            // Alert agregat per dapur — SATU notifikasi ringkas untuk semua
            // kamera offline di dapur ini; delay = jendela agregasi supaya
            // kematian bersamaan (burst) terhitung dalam satu pesan. Dedupe +
            // cooldown per dapur lewat jendela unique CctvDapurAlertJob.
            CctvDapurAlertJob::dispatch(
                $cctv->dapur_id,
                Log::sharedContext()['correlation_id'] ?? null
            )->delay(now()->addSeconds(
                max(1, (int) config('cctv.alerts.aggregate_seconds', 60))
            ));
        }

        return $transitioned ? 'offline' : null;
    }
}
