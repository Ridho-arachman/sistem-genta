<?php

namespace App\Jobs;

use App\Models\Cctv;
use App\Models\Dapur;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class CctvAlertJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var array<int, int> */
    public array $backoff = [30, 120];

    public function __construct(
        public string $cctvId,
        public string $status, // 'offline' | 'maintenance' | 'online'
        public bool $notifyAdmins = true,
        public ?string $correlationId = null
    ) {}

    public function uniqueId(): string
    {
        return 'cctv-alert:'.$this->cctvId.':'.$this->status;
    }

    public function uniqueUntil(): \DateTimeInterface
    {
        // Cooldown alert per kamera (issue #153): jendela unique per
        // cctv+status — dispatch duplikat di dalamnya dibuang.
        return now()->addMinutes((int) config('cctv.flapping.alert_cooldown_minutes', 5));
    }

    public function handle(FcmService $fcmService): void
    {
        if (filled($this->correlationId)) {
            Log::withContext(['correlation_id' => $this->correlationId]);
        }

        $cctv = Cctv::with('dapur')->find($this->cctvId);

        if (! $cctv) {
            Log::warning('CctvAlertJob: CCTV not found', ['cctv_id' => $this->cctvId]);

            return;
        }

        $dapur = $cctv->dapur;

        if ($this->notifyAdmins) {
            // Notify all admins
            $fcmService->sendToAdmins([
                'title' => '📷 Notifikasi CCTV',
                'body' => "Kamera {$cctv->nama} berstatus ".$this->getStatusLabel($this->status),
                'icon' => 'ic_stat_icon_config_sample',
                'color' => $this->getStatusColor($this->status),
                'sound' => 'default',
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ], [
                'type' => 'cctv_alert',
                'cctv_name' => $cctv->nama,
                'status' => $this->status,
                'dapur_id' => $dapur?->id,
                'action_url' => $dapur ? "/admin/cctvs?dapur_id={$dapur->id}" : null,
            ]);
        } elseif ($dapur) {
            // Notify pengawas assigned to this dapur (relasi pivot dapur_user)
            $pengawas = User::where('role', 'pengawas')
                ->whereHas('dapurs', function ($q) use ($dapur) {
                    $q->where('dapur_user.dapur_id', $dapur->id);
                })
                ->get();

            foreach ($pengawas as $user) {
                $fcmService->sendCctvAlert(
                    $user->id,
                    $cctv->nama,
                    $this->status,
                    $dapur->id
                );
            }
        }
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'offline' => '🔴 OFFLINE',
            'maintenance' => '🟡 MAINTENANCE',
            'online' => '🟢 ONLINE',
            default => ucfirst($status),
        };
    }

    private function getStatusColor(string $status): string
    {
        return match ($status) {
            'offline' => '#ef4444',
            'maintenance' => '#f59e0b',
            'online' => '#22c55e',
            default => '#22c55e',
        };
    }
}
