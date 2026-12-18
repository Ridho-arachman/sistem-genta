<?php

namespace App\Jobs;

use App\Models\Cctv;
use App\Services\CctvStatusService;
use App\Services\MediaMtxClient;
use App\Services\RtspProbe;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Probe sekumpulan kamera (chunk) lalu terapkan state machine status.
 * Dipakai rekonsiliasi (chunk kamera ambigu) dan cek segera saat admin
 * menyimpan kamera (single, dengan warm — sumber on-demand butuh waktu
 * mulai sebelum playlist bisa dibaca).
 *
 * Probe paralel via Http::pool di dalam MediaMtxClient::probeServingBulk;
 * ffprobe langsung hanya last-resort bila MediaMTX/HLS tak bisa dihubungi.
 */
class CctvProbeJob implements ShouldQueue
{
    use Queueable;

    /** Chunk probe (pool ~12 dtk) atau warm single-camera (≤ 20 dtk) + probe. */
    public int $timeout = 120;

    public int $tries = 2;

    /** @var array<int, int> */
    public array $backoff = [30];

    /**
     * @param  list<string>  $cctvIds
     */
    public function __construct(
        public array $cctvIds,
        public bool $warm = false,
        public ?string $correlationId = null
    ) {}

    public function handle(MediaMtxClient $mediaMtx, RtspProbe $probe, CctvStatusService $status): void
    {
        if (filled($this->correlationId)) {
            Log::withContext(['correlation_id' => $this->correlationId]);
        }

        $cctvs = Cctv::whereIn('id', $this->cctvIds)
            ->where('status', '!=', 'maintenance')
            ->get();

        if ($cctvs->isEmpty()) {
            return;
        }

        $first = $cctvs->first();

        if ($this->warm && $cctvs->count() === 1 && filled($first->stream_key)) {
            $mediaMtx->warmPath($first->stream_key);
        }

        $streamKeys = $cctvs->pluck('stream_key')->filter()->values()->all();
        $results = $mediaMtx->probeServingBulk($streamKeys);

        foreach ($cctvs as $cctv) {
            if (! $cctv->stream_key) {
                continue;
            }

            $alive = $results[$cctv->stream_key] ?? null;

            if ($alive === null) {
                // MediaMTX/HLS tak bisa dihubungi — ffprobe langsung ke kamera.
                $alive = $probe->isReachable($cctv->rtsp_url);
            }

            if ($alive === null) {
                // Tidak bisa diverifikasi: biarkan status lama (strike tidak berubah).
                $cctv->forceFill(['last_checked_at' => now()])->saveQuietly();

                continue;
            }

            $alive
                ? $status->applySuccess($cctv, 'probe')
                : $status->applyFailure($cctv, 'probe');
        }
    }
}
