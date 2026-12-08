<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\Dapur;
use App\Models\Organisasi;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RuangKerjaController extends Controller
{
    /**
     * Ruang kerja per divisi (humas/sdm/organisasi/mitra).
     * Admin boleh akses semua ruang; divisi hanya ruang sesuai role-nya.
     */
    public function show(Request $request, string $divisi)
    {
        $user = $request->user();

        if (! $user->isAdmin() && $user->role !== $divisi) {
            abort(403, 'Akses ditolak. Bukan ruang kerja divisi Anda.');
        }

        // Ringkasan kartu per divisi. Satu query per kartu, tanpa N+1.
        $cards = collect([
            ['key' => 'berita', 'label' => 'Berita Draft', 'permission' => 'module.berita', 'count' => Berita::where('created_by', $user->id)->where('status', 'draft')->count()],
            ['key' => 'pegawai', 'label' => 'Pegawai', 'permission' => 'module.pegawai', 'count' => Pegawai::where('created_by', $user->id)->count()],
            ['key' => 'organisasi', 'label' => 'Unit Organisasi', 'permission' => 'module.organisasi', 'count' => Organisasi::where('created_by', $user->id)->count()],
            ['key' => 'dapur', 'label' => 'Dapur Terdaftar', 'permission' => 'module.dapur', 'count' => Dapur::count()],
        ])->filter(fn (array $card) => $user->isAdmin() || Gate::allows($card['permission']))->values()->all();

        return view('ruang-kerja.index', compact('user', 'divisi', 'cards'));
    }
}
