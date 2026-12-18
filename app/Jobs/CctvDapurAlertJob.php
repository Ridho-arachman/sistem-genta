<?php

namespace App\Jobs;

use App\Models\Cctv;
use App\Models\Dapur;
use App\Services\FcmService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Alert agregat CCTV offline per dapur (issue #152 tahap 3).
 *
 * Beberapa kamera offline dalam satu dapur = SATU notifikasi ringkas
 * ("Dapur X: N kamera offline"), bukan N FCM per kamera. Dijadwalkan dengan
 * delay agregasi (cctv.alerts.aggregate_seconds) supaya kamera yang mati
 * bersamaan (mis. internet satu daerah putus) terhitung dalam satu
 * notifikasi; jendela unique per dapur = agregasi + cooldown
 * (cctv.flapping.alert_cooldown_minutes) = dedupe.
 *
 * Jaminan kerusakan bukan notifikasi ini, melainkan entri kerusakan otomatis
 * di laporan anomali CCTV (CctvDamageTracker) — notifikasi yang terlewat
 * tidak membuat kerusakan hilang dari checklist.
 */
class CctvDapurAlertJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(
        public string $dapurId,
        public ?string $correlationId = null
    ) {}

    public function uniqueId(): string
    {
        return 'cctv-dapur-alert:'.$this->dapurId;
    }

    public function uniqueUntil(): \DateTimeInterface
    {
        // Jendela unique = delay agregasi + cooldown per dapur: dispatch
        // duplikat di dalamnya dibuang di level queue (melengkapi cooldown
        // Cache di handle yang berlaku lintas driver queue).
        return now()->addSeconds($this->cooldownSeconds());
    }

    public function handle(FcmService $fcmService): void
    {
        if (filled($this->correlationId)) {
            Log::withContext(['correlation_id' => $this->correlationId]);
        }

        $dapur = Dapur::find($this->dapurId);

        if (! $dapur) {
            return;
        }

        // Cooldown per dapur di level handle: prevents duplicate notifications
        // within the window REGARDLESS of queue driver — complements the
        // ShouldBeUnique window (queue-level). Robust against bursts where
        // multiple jobs actually run (e.g. queue sync, or the unique lock
        // expiring while an earlier job is still in flight).
        $cooldownKey = 'cctv:dapur-alert-sent:'.$dapur->id;

        if (Cache::has($cooldownKey)) {
            return;
        }

        // Hitung hanya kematian terverifikasi: status_changed_at terisi berarti
        // kamera pernah bertransisi state machine (hidup lalu mati). Kamera
        // default-offline tanpa riwayat transisi — targetnya belum terkonfigurasi
        // di lingkungan ini (data lama / placeholder) — adalah "unconfigured",
        // bukan kerusakan hardware, dan tidak boleh membanjiri notifikasi.
        $offlineNames = Cctv::where('dapur_id', $dapur->id)
            ->where('status', 'offline')
            ->whereNotNull('status_changed_at')
            ->pluck('nama');

        $count = $offlineNames->count();

        if ($count === 0) {
            // Semua sudah pulih sebelum job jalan (jendela agregasi) —
            // jangan kirim notifikasi basi.
            return;
        }

        $body = $dapur->nama.': '.$count.' kamera offline';

        if ($count <= 8) {
            $body .= ' ('.$offlineNames->implode(', ').')';
        } else {
            $body .= ' ('.$offlineNames->take(8)->implode(', ').', dan '.$count.' total)';
        }

        $fcmService->sendToAdmins([
            'title' => '📷 CCTV Offline — '.$dapur->nama,
            'body' => $body,
            'icon' => 'ic_stat_icon_config_sample',
            'color' => '#ef4444',
            'sound' => 'default',
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        ], [
            'type' => 'cctv_dapur_alert',
            'dapur_id' => $dapur->id,
            'offline_count' => $count,
            'action_url' => '/admin/cctvs?dapur_id='.$dapur->id,
        ]);

        // Set cooldown key (sama dengan jendela unique): notifikasi berikutnya
        // untuk dapur ini ditekan selama window agregasi + cooldown.
        Cache::put($cooldownKey, true, $this->cooldownSeconds());

        Log::info('Notifikasi agregat CCTV offline per dapur terkirim', [
            'event' => 'cctv.dapur_alert_sent',
            'dapur_id' => $dapur->id,
            'offline_count' => $count,
        ]);
    }

    private function cooldownSeconds(): int
    {
        $aggregate = max(1, (int) config('cctv.alerts.aggregate_seconds', 60));
        $cooldown = max(0, (int) config('cctv.flapping.alert_cooldown_minutes', 5));

        return $aggregate + $cooldown * 60;
    }
}
