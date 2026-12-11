<?php

namespace App\Http\Controllers;

use App\Models\Dapur;
use Illuminate\Http\Request;

class MitraDapurController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $dapurs = Dapur::where('mitra_id', $user->id)
            ->withCount('cctvs')
            ->withCount(['cctvs as cctvs_online_count' => fn ($q) => $q->where('status', 'online')])
            ->latest()
            ->paginate(10);

        $dapurData = $dapurs->getCollection()->map(function ($d) {
            $totalCctvs = $d->cctvs_count ?? 0;
            $onlineCctvs = $d->cctvs_online_count ?? 0;

            return [
                'id' => $d->id,
                'nama' => $d->nama,
                'kecamatan' => $d->kecamatan,
                'kabupaten_kota' => $d->kabupaten_kota,
                'provinsi' => $d->provinsi,
                'alamat' => $d->alamat,
                'status_verifikasi' => $d->status_verifikasi ?? 'belum_verifikasi',
                'cctvs_count_total' => $totalCctvs,
                'cctvs_count_online' => $onlineCctvs,
                'progress' => $d->progress,
                'status' => $d->status_label,
                'statusClass' => $d->status_badge,
            ];
        })->toArray();

        $allKecamatanMap = collect(config('banten.kabupaten_kota'))->mapWithKeys(fn ($kab) => [
            $kab => collect(config('banten.kecamatan')[$kab] ?? [])->values(),
        ]);

        return view('mitra.dapurs.index', compact('dapurs', 'dapurData', 'allKecamatanMap'));
    }

    public function create()
    {
        $kecamatanMapping = config('banten.kecamatan');

        return view('mitra.dapurs.create', compact('kecamatanMapping'));
    }

    public function store(Request $request)
    {
        // Ajukan dapur baru: mitra + editor dapur di room aktif (DapurPolicy::create).
        $this->authorize('create', Dapur::class);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'map_embed_url' => ['nullable', 'url', 'max:2000'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten_kota' => ['required', 'string', 'max:100'],
        ]);

        if (! in_array($validated['kabupaten_kota'], config('banten.kabupaten_kota'), true)) {
            return back()->withErrors(['kabupaten_kota' => 'Kabupaten/Kota harus di wilayah Banten.'])->withInput();
        }

        $validated['provinsi'] = config('banten.provinsi');
        $validated['mitra_id'] = auth()->id();
        $validated['status_verifikasi'] = 'belum_verifikasi';

        Dapur::create($validated);

        return redirect()->route('mitra.dapurs.index')->with('status', 'Dapur berhasil diajukan. Tunggu verifikasi admin.');
    }

    public function show(Dapur $dapur)
    {
        $user = auth()->user();

        if (! $user->canAccessDapur($dapur->id)) {
            abort(403);
        }

        $dapur->load(['cctvs', 'mitra']);

        return view('mitra.dapurs.show', compact('dapur'));
    }

    public function edit(Dapur $dapur)
    {
        $user = auth()->user();

        if (! $user->canAccessDapur($dapur->id)) {
            abort(403);
        }

        $kecamatanMapping = config('banten.kecamatan');

        return view('mitra.dapurs.edit', compact('dapur', 'kecamatanMapping'));
    }

    public function update(Request $request, Dapur $dapur)
    {
        $user = auth()->user();

        if (! $user->canAccessDapur($dapur->id)) {
            abort(403);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'map_embed_url' => ['nullable', 'url', 'max:2000'],
            'kecamatan' => ['required', 'string', 'max:100'],
            'kabupaten_kota' => ['required', 'string', 'max:100'],
        ]);

        if (! in_array($validated['kabupaten_kota'], config('banten.kabupaten_kota'), true)) {
            return back()->withErrors(['kabupaten_kota' => 'Kabupaten/Kota harus di wilayah Banten.'])->withInput();
        }

        $validated['provinsi'] = config('banten.provinsi');

        // Mitra tidak boleh mengubah status_verifikasi (dikelola admin).
        unset($validated['status_verifikasi']);

        $dapur->update($validated);

        return redirect()->route('mitra.dapurs.index')->with('status', 'Dapur berhasil diperbarui.');
    }
}
