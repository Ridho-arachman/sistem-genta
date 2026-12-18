<?php

use App\Console\Commands\CctvReconcile;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Rekonsiliasi MediaMTX + state machine status kamera (issue #153 tahap 2) —
// pengganti cron health-check sequential per dapur (dipensiunkan). Cadence
// konfigurabel via CCTV_RECONCILE_EVERY_MINUTES (SLA deteksi 2-5 menit);
// Event::everyMinutes(N) tidak ada di Laravel — cron */N untuk N konfigurabel.
$reconcileEveryMinutes = max(1, (int) config('cctv.reconcile.every_minutes', 2));

Schedule::command(CctvReconcile::class)
    ->cron("*/{$reconcileEveryMinutes} * * * *")
    ->withoutOverlapping();
