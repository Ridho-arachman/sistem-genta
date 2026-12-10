<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\Dapur;
use App\Models\Pegawai;
use App\Models\UnitOrganisasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PortalController extends Controller
{
    /**
     * Portal launcher: menampilkan kartu modul yang diizinkan pengguna.
     * Hanya akun web yang boleh (dipaksa oleh restrict.platform); mobile
     * tetap menggunakan alur aplikasinya sendiri.
     */
    public function index(Request $request)
    {
        $allowed = self::allowedModules($request->user());

        return view('portal.index', [
            'modules' => $allowed,
            'hasModules' => count($allowed) > 0,
            'rooms' => self::allRooms($request->user()),
        ]);
    }

    /**
     * Definisi semua modul portal. Dipakai bersama oleh halaman /portal
     * dan header shell web (pengalih modul), supaya selalu konsisten.
     */
    public static function allModules(User $user): array
    {
        return [
            [
                'key' => 'users',
                'label' => 'Manajemen Pengguna',
                'icon' => 'users',
                'description' => 'Kelola akun, role, dan izin modul pengguna.',
                'permission' => 'module.users',
                'route' => 'admin.users',
                'match' => ['admin.users*'],
            ],
            [
                'key' => 'dapur',
                'label' => 'Dapur',
                'icon' => 'building',
                'description' => 'Kelola data dapur, wilayah, dan status operasional.',
                'permission' => 'module.dapur',
                'route' => match (true) {
                    $user->isPimpinan() => 'pimpinan.dapurs.index',
                    $user->isMitra() => 'mitra.dapurs.index',
                    default => 'admin.dapurs.index',
                },
                'match' => ['admin.dapurs*', 'pimpinan.dapurs*', 'mitra.dapurs*'],
            ],
            [
                'key' => 'cctv',
                'label' => 'CCTV',
                'icon' => 'video',
                'description' => 'Registrasi kamera, health check, dan live preview.',
                'permission' => 'module.cctv',
                'route' => $user->isPimpinan() ? 'pimpinan.cctvs.index' : 'admin.cctvs.index',
                'match' => ['admin.cctvs*', 'pimpinan.cctvs*'],
            ],
            [
                'key' => 'anomali',
                'label' => 'Laporan Anomali CCTV',
                'icon' => 'warning',
                'description' => 'Pantau dan tangani laporan anomali kamera.',
                'permission' => 'module.cctv_anomalies',
                'route' => $user->isPimpinan() ? 'pimpinan.cctv-anomalies.index' : 'admin.cctv-anomalies.index',
                'match' => ['admin.cctv-anomalies*', 'pimpinan.cctv-anomalies*'],
            ],
            [
                'key' => 'laporan',
                'label' => 'Laporan & Inspeksi',
                'icon' => 'document-text',
                'description' => 'Buat, pantau, dan ekspor laporan pengawasan.',
                'permission' => 'module.reports',
                'route' => $user->isPimpinan() ? 'pimpinan.laporan.index' : 'admin.laporan.index',
                'match' => ['admin.laporan*', 'pimpinan.laporan*', 'admin.inspeksi*', 'pimpinan.inspeksi*'],
            ],
            [
                'key' => 'settings',
                'label' => 'Pengaturan',
                'icon' => 'cog',
                'description' => 'Pengaturan aplikasi dan profil akun.',
                'permission' => 'module.settings',
                'route' => 'admin.settings',
                'match' => ['admin.settings*'],
            ],
        ];
    }

    /**
     * Modul yang diizinkan untuk user (dipakai kartu portal + pengalih modul
     * di header shell web).
     */
    public static function allowedModules(User $user): array
    {
        return array_values(array_filter(
            self::allModules($user),
            fn (array $module) => Gate::allows($module['permission']),
        ));
    }

    /**
     * Kartu ruangan milik user: semua room yang bisa diakses (dari
     * availableRooms()) + modul yang diizinkan per room (dari baris
     * user_room_roles) + statistik ringkas data per room.
     *
     * Statistik memakai satu agregat per model (groupBy room_id) supaya
     * tidak N+1; tetap dibatasi ke room milik user (whereIn room_id),
     * jadi tidak membocorkan data room lain.
     */
    public static function allRooms(User $user): array
    {
        $rooms = $user->availableRooms();

        if ($rooms->isEmpty()) {
            return [];
        }

        $roomIds = $rooms->pluck('id')->map(fn ($id) => (string) $id)->unique()->values()->all();

        $stats = [
            'berita' => self::countByRoom(Berita::class, $roomIds),
            'pegawai' => self::countByRoom(Pegawai::class, $roomIds),
            'dapur' => self::countByRoom(Dapur::class, $roomIds),
            'unit_organisasi' => self::countByRoom(UnitOrganisasi::class, $roomIds),
        ];

        return $rooms->groupBy('id')->map(function ($rows) use ($stats) {
            /** @var Room $room */
            $room = $rows->first();
            $id = (string) $room->id;

            return [
                'room' => $room,
                'modules' => $rows->pluck('pivot.module_id')->unique()->values()->all(),
                'roles' => $rows->pluck('pivot.role')->unique()->values()->all(),
                'stats' => [
                    'berita' => (int) ($stats['berita'][$id] ?? 0),
                    'pegawai' => (int) ($stats['pegawai'][$id] ?? 0),
                    'dapur' => (int) ($stats['dapur'][$id] ?? 0),
                    'unit_organisasi' => (int) ($stats['unit_organisasi'][$id] ?? 0),
                ],
            ];
        })->values()->all();
    }

    /**
     * Hitung baris per room_id dalam sekali query (hindari N+1).
     *
     * @param  array<int, string>  $roomIds
     * @return array<string, int>
     */
    protected static function countByRoom(string $model, array $roomIds): array
    {
        /** @var Model $model */
        return $model::withoutRoomScope()
            ->whereIn('room_id', $roomIds)
            ->groupBy('room_id')
            ->selectRaw('room_id, count(*) as aggregate')
            ->pluck('aggregate', 'room_id')
            ->map(fn ($count) => (int) $count)
            ->all();
    }
}
