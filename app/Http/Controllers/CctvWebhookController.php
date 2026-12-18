<?php

namespace App\Http\Controllers;

use App\Jobs\CctvWebhookEventJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Endpoint internal penerima webhook MediaMTX (hook runOnAvailable /
 * runOnUnavailable, issue #151). Hook memanggil dengan token shared
 * CCTV_WEBHOOK_TOKEN di header Authorization Bearer. Event dicatat ke log
 * lalu langsung di-ACK — tidak ada pemrosesan berat di sini (rekonsiliasi +
 * probe target = tahap 2, alert = tahap 3).
 */
class CctvWebhookController extends Controller
{
    public function event(Request $request)
    {
        $token = (string) config('cctv.mediamtx.webhook_token');

        // Token kosong = webhook dinonaktifkan: tolak semua (fail closed).
        if ($token === '' || ! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'event' => ['required', 'string', 'in:available,unavailable'],
            'path' => ['required', 'string', 'max:255'],
            'source_type' => ['nullable', 'string', 'max:64'],
            'source_id' => ['nullable', 'string', 'max:64'],
        ]);

        Log::info('MediaMTX webhook: event path diterima', [
            'event' => $validated['event'],
            'path' => $validated['path'],
            'source_type' => $validated['source_type'] ?? null,
            'source_id' => $validated['source_id'] ?? null,
        ]);

        // State machine status (issue #153 tahap 2) dijalankan sebagai job —
        // endpoint tetap ringan (log + dispatch, < 200 ms).
        CctvWebhookEventJob::dispatch(
            $validated['path'],
            $validated['event'],
            Log::sharedContext()['correlation_id'] ?? null
        );

        return response()->noContent();
    }
}
