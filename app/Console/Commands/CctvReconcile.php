<?php

namespace App\Console\Commands;

use App\Jobs\CctvProbeJob;
use App\Models\Cctv;
use App\Services\CctvStatusService;
use App\Services\MediaMtxClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Rekonsiliasi MediaMTX terjadwal (issue #153 tahap 2) — pengganti cron
 * health-check sequential per dapur. Satu siklus:
 *
 * 1. SATU panggilan berpaginasi /v3/paths/list (itemsPerPage=1000 — bukan
 *    paths/get per path: ~8 ms × 3.200 = 25+ dtk, temuan #150).
 * 2. Path terdaftar + `available` → sinyal sukses (liveness = `available`,
 *    bukan `online` yang merupakan properti tipe sumber).
 * 3. Path hilang (mis. restart MediaMTX — path runtime tidak selamat) →
 *    re-register chunked (budget per siklus, ~22 ms/path).
 * 4. `available` false pada kamera pull-mode = ambigu (idle vs sumber mati —
 *    identik via API, temuan #150) → probe target via job chunk.
 * 5. `available` false pada kamera push-mode = publisher putus (fakta, bukan
 *    ambigu — penonton yang pergi tidak memutus source publisher) → strike.
 *
 * Probe dijalankan sebagai job chunk (paralel di dalam job via Http::pool,
 * antar job paralel bila worker lebih dari satu).
 */
#[Signature('cctv:reconcile')]
#[Description('Rekonsiliasi path MediaMTX + state machine status kamera (pengganti cctv:health-check)')]
class CctvReconcile extends Command
{
    public function handle(MediaMtxClient $mediaMtx, CctvStatusService $status): int
    {
        $startedAt = microtime(true);

        if (! $mediaMtx->isConfigured()) {
            $this->warn('Control API MediaMTX belum dikonfigurasi — rekonsiliasi dilewati.');

            return self::SUCCESS;
        }

        $paths = $mediaMtx->listPaths();

        if ($paths === null) {
            Log::warning('Rekonsiliasi CCTV: MediaMTX tidak bisa dihubungi — siklus dilewati');
            $this->warn('MediaMTX tidak bisa dihubungi — siklus dilewati.');

            return self::SUCCESS;
        }

        $registered = collect($paths)->keyBy('name');

        $cctvs = Cctv::whereNotNull('stream_key')
            ->where('status', '!=', 'maintenance')
            ->orderBy('id') // ULID = time-sortable: urutan chunk deterministik.
            ->get();

        $reregisterBudget = (int) config('cctv.reconcile.reregister_chunk', 200);
        $probeChunkSize = max(1, (int) config('cctv.reconcile.probe_chunk', 50));
        $correlationId = Log::sharedContext()['correlation_id'] ?? null;

        $available = $pushOffline = $reregistered = $reregisterSkipped = 0;
        $toProbe = [];

        foreach ($cctvs as $cctv) {
            $item = $registered->get($cctv->stream_key);
            $isPull = filled($cctv->rtsp_url);

            if ($item === null) {
                if ($reregisterBudget <= 0) {
                    $reregisterSkipped++;

                    continue;
                }

                $reregisterBudget--;

                if ($mediaMtx->addPath($cctv->stream_key, $cctv->rtsp_url)) {
                    $reregistered++;
                }

                // Baru terdaftar: path masih idle. Pull-mode bisa langsung
                // diprobe (probe memicu pull); push-mode menunggu publisher
                // (webhook available / siklus berikutnya) — jangan dihakimi.
                if ($isPull) {
                    $toProbe[] = $cctv->id;
                }

                continue;
            }

            if (($item['available'] ?? false) === true) {
                $status->applySuccess($cctv, 'reconcile');
                $available++;

                continue;
            }

            if ($isPull) {
                $toProbe[] = $cctv->id;
            } else {
                $status->applyFailure($cctv, 'reconcile');
                $pushOffline++;
            }
        }

        $probeJobs = 0;

        foreach (array_chunk($toProbe, $probeChunkSize) as $chunk) {
            CctvProbeJob::dispatch($chunk, false, $correlationId);
            $probeJobs++;
        }

        $seconds = round(microtime(true) - $startedAt, 2);

        Log::info('cctv:reconcile cycle', [
            'cameras' => $cctvs->count(),
            'paths_in_mediamtx' => $registered->count(),
            'available' => $available,
            'push_offline_strikes' => $pushOffline,
            're_registered' => $reregistered,
            'reregister_skipped_budget' => $reregisterSkipped,
            'queued_for_probe' => count($toProbe),
            'probe_jobs' => $probeJobs,
            'seconds' => $seconds,
        ]);

        $this->info(sprintf(
            'Reconciled %d cameras: %d available, %d re-registered (%d skipped), %d push-offline strikes, %d queued for probe in %d jobs — %.2fs.',
            $cctvs->count(),
            $available,
            $reregistered,
            $reregisterSkipped,
            $pushOffline,
            count($toProbe),
            $probeJobs,
            $seconds
        ));

        return self::SUCCESS;
    }
}
