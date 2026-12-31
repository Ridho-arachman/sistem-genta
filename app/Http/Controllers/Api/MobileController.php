<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dapur;
use App\Models\FcmToken;
use App\Services\GeofenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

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
    public function autoCheckin(Request $request, GeofenceService $geofence)
    {
        $validated = $request->validate([
            'dapur_id' => ['required', 'exists:dapurs,id'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'trigger' => ['required', 'in:entry,exit,dwell'],
            'gps_accuracy' => ['required', 'numeric', 'min:0'],
            'gps_captured_at' => ['required', 'date'],
            'is_mock_location' => ['sometimes', 'boolean'],
        ]);

        $dapur = Dapur::findOrFail($validated['dapur_id']);

        // Sama seperti form web: pengawas hanya boleh lapor untuk dapur yang ditugaskan.
        abort_unless(Auth::user()->canAccessDapur($dapur->id), 403);

        // dwell tetap diabaikan (tidak memicu check-in).
        if ($validated['trigger'] === 'dwell') {
            return response()->json(['status' => 'ignored']);
        }

        if (! in_array($validated['trigger'], ['entry', 'exit'], true)) {
            return response()->json(['status' => 'ignored']);
        }

        $isMock = filter_var($validated['is_mock_location'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $lat = (float) $validated['lat'];
        $lng = (float) $validated['lng'];
        $accuracy = (float) $validated['gps_accuracy'];
        $capturedAt = $validated['gps_captured_at'];

        // Validasi sinyal GPS bersama (mock, accuracy, umur, future skew).
        try {
            $geofence->validateGpsSignal($accuracy, $capturedAt, $isMock);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->validator->errors()], 422);
        }

        // Validasi geofence dapur (koordinat ada, dalam radius).
        try {
            $distanceM = $geofence->validateGeofence($dapur, $lat, $lng);
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->validator->errors()], 422);
        }

        $status = $validated['trigger'] === 'entry' ? 'checked_in' : 'checked_out';

        return response()->json([
            'status' => $status,
            'dapur_id' => $dapur->id,
            'distance_m' => (float) $distanceM,
        ]);
    }
}
