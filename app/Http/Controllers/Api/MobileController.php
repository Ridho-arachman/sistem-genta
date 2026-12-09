<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dapur;
use App\Models\FcmToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MobileController extends Controller
{
    /**
     * Store FCM token for push notifications.
     */
    public function storeFcmToken(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'platform' => ['required', 'in:android,ios,web'],
        ]);

        // Update or create FCM token for current user
        FcmToken::updateOrCreate(
            ['user_id' => Auth::id(), 'token' => $validated['token']],
            [
                'platform' => $validated['platform'],
                'last_used_at' => now(),
            ]
        );

        // Clean up old tokens (keep max 3 per user)
        $oldTokens = FcmToken::where('user_id', Auth::id())
            ->orderBy('last_used_at', 'desc')
            ->offset(3)
            ->limit(PHP_INT_MAX)
            ->pluck('id');

        FcmToken::whereIn('id', $oldTokens)->delete();

        return response()->json(['status' => 'ok']);
    }

    /**
     * Auto check-in via geofence trigger.
     *
     * Geofence hanya mencatat status kehadiran dan TIDAK menulis baris `laporans`,
     * karena baris laporan harus lengkap (foto + GPS + 5 indikator) dan tidak boleh
     * ada placeholder kosong.
     */
    public function autoCheckin(Request $request)
    {
        $validated = $request->validate([
            'dapur_id' => ['required', 'exists:dapurs,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'trigger' => ['required', 'in:entry,exit,dwell'],
        ]);

        if (! in_array($validated['trigger'], ['entry', 'exit'], true)) {
            return response()->json(['status' => 'ignored']);
        }

        $dapur = Dapur::findOrFail($validated['dapur_id']);

        // Sama seperti form web: pengawas hanya boleh lapor untuk dapur yang ditugaskan.
        abort_unless(Auth::user()->canAccessDapur($dapur->id), 403);

        if ($validated['trigger'] === 'entry') {
            return response()->json([
                'status' => 'checked_in',
                'dapur_id' => $dapur->id,
            ]);
        }

        return response()->json([
            'status' => 'checked_out',
            'dapur_id' => $dapur->id,
        ]);
    }
}
