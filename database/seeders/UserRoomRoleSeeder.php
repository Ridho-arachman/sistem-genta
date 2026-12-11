<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\User;
use App\Models\UserRoomRole;
use Illuminate\Database\Seeder;

/**
 * Assign semua user existing ke room default (unit-mbg) dengan role sesuai
 * divisi mereka. Idempotent: aman dijalankan berulang.
 *
 * Grant issue #103: pengawas `laporan` viewer -> editor (pintu tulis laporan
 * lewat `LaporanPolicy::create`), pimpinan + `cctv` viewer (pintu baca anomali
 * CCTV lewat `CctvAnomalyReportPolicy`).
 */
class UserRoomRoleSeeder extends Seeder
{
    /**
     * Modul + role per role user (divisi → modul mereka). Beberapa divisi
     * membaca lebih dari satu modul, jadi nilainya daftar grant 4D. Pintu
     * kontroler kini gate fail-closed lewat matriks ini: hanya modul yang
     * terdaftar di sini yang bisa dibuka role tsb (mis. pimpinan dapur read-only).
     *
     * Isu #103: pengawas naik ke `laporan` editor karena dua pintu tulis
     * (`InspeksiController@create` dan `LaporanController@store`) melewati
     * `LaporanPolicy::create` dan pola #87 menetapkan tulis = editor; pimpinan
     * mendapat grant `cctv` viewer supaya `CctvAnomalyReportPolicy` yang sudah
     * terpasang di pintu kontrolernya tetap mengizinkan baca (fail-closed tanpa
     * baris akan menolak akses baca yang selama ini mereka punya).
     */
    const ROLE_MODULE_MAP = [
        'admin' => [['module_id' => 'users', 'role' => 'superadmin']],
        'pimpinan' => [
            ['module_id' => 'laporan', 'role' => 'viewer'],
            ['module_id' => 'dapur', 'role' => 'viewer'],
            ['module_id' => 'organisasi', 'role' => 'viewer'],
            ['module_id' => 'cctv', 'role' => 'viewer'],
        ],
        'pengawas' => [
            ['module_id' => 'laporan', 'role' => 'editor'],
            ['module_id' => 'dapur', 'role' => 'viewer'],
        ],
        'kepala_dapur' => [['module_id' => 'dapur', 'role' => 'viewer']],
        'humas' => [['module_id' => 'humas', 'role' => 'admin_unit']],
        'sdm' => [['module_id' => 'sdm', 'role' => 'admin_unit']],
        'organisasi' => [['module_id' => 'organisasi', 'role' => 'admin_unit']],
        'mitra' => [['module_id' => 'dapur', 'role' => 'editor']],
    ];

    public function run(): void
    {
        $room = Room::query()->where('kode', 'unit-mbg')->first();

        if (! $room) {
            $this->command->warn('Room unit-mbg tidak ditemukan. Jalankan RoomSeeder lebih dulu.');

            return;
        }

        User::query()->each(function (User $user) use ($room) {
            $map = self::ROLE_MODULE_MAP[$user->role] ?? [];

            foreach ($map as $grant) {
                UserRoomRole::query()->firstOrCreate([
                    'user_id' => $user->id,
                    'room_id' => $room->id,
                    'module_id' => $grant['module_id'],
                    'role' => $grant['role'],
                ], [
                    'is_active' => true,
                ]);
            }

            // Default active room untuk sesi pertama (sama seperti login default).
            if (! $user->active_room_id) {
                $user->forceFill(['active_room_id' => $room->id])->saveQuietly();
            }
        });

        $this->command->info('User room roles seeded successfully!');
    }
}
