<?php

namespace App\Jobs;

use App\Models\Cctv;
use App\Services\CctvStatusService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Terapkan event webhook MediaMTX (runOnAvailable/runOnUnavailable, tahap 1)
 * ke state machine status kamera. Endpoint internal hanya log + dispatch
 * supaya responsnya tetap < 200 ms; logika status ada di sini.
 *
 * Catatan flapping: `unavailable` juga menyala saat source on-demand ditutup
 * setelah penonton terakhir pergi (closeAfter) — strike palsu yang dikoreksi
 * probe siklus berikutnya (success reset counter). Untuk path mode publisher,
 * `unavailable` = publisher putus (penonton pergi tidak memutus source).
 */
class CctvWebhookEventJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 30;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30];

    public function __construct(
        public string $path,
        public string $event,
        public ?string $correlationId = null
    ) {}

    public function handle(CctvStatusService $status): void
    {
        if (filled($this->correlationId)) {
            Log::withContext(['correlation_id' => $this->correlationId]);
        }

        $cctv = Cctv::where('stream_key', $this->path)->first();

        // Path tak dikenal (mis. path uji manual) atau maintenance: abaikan.
        if (! $cctv || $cctv->status === 'maintenance') {
            return;
        }

        if ($this->event === 'available') {
            $status->applySuccess($cctv, 'webhook');
        } else {
            $status->applyFailure($cctv, 'webhook');
        }
    }
}
