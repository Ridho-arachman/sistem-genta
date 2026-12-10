<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * Halaman pilih room — hanya untuk user yang belum punya active room
     * (redirect dari EnsureRoomContext) maupun user yang ingin pindah room.
     */
    public function select()
    {
        $user = auth()->user();
        $rooms = $user->availableRooms();

        // full_path menelusuri rantai parent; eager-load beberapa level supaya
        // tidak memicu LazyLoadingViolation saat preventLazyLoading aktif.
        $rooms->load('parent.parent.parent.parent.parent');
        $user->loadMissing('activeRoom');

        $activeRoom = $user->activeRoom;

        return view('room.select', compact('rooms', 'activeRoom'));
    }

    /**
     * Set active room lalu kembali ke halaman asal (atau dashboard).
     */
    public function switch(Request $request)
    {
        $validated = $request->validate([
            'room_id' => ['required', 'string'],
        ]);

        $user = auth()->user();

        if (! $user->setActiveRoom($validated['room_id'])) {
            abort(403, 'Anda tidak memiliki akses ke ruangan tersebut.');
        }

        return redirect()->intended('/dashboard')
            ->with('status', 'Ruangan aktif berhasil diubah.');
    }
}
