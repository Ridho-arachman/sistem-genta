<?php

namespace App\Http\Controllers;

use App\Models\ProgramPembinaan;
use App\Models\UnitOrganisasi;
use Illuminate\Http\Request;

class OrganisasiController extends Controller
{
    /**
     * Organisasi CRUD untuk divisi Organisasi & admin (web, butuh login + role organisasi/admin).
     * - Organisasi & admin: akses penuh CRUD unit + program.
     * - Pimpinan: read-only (index, show).
     * - Role lain: 403.
     */
    public function __construct()
    {
        $this->authorizeOrganisasi();
    }

    /**
     * Gate akses modul organisasi.
     */
    protected function authorizeOrganisasi(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Akses ditolak. Harus login.');
        }

        $isOrganisasi = $user->role === 'organisasi';
        $isAdmin = $user->role === 'admin';
        $isPimpinan = $user->role === 'pimpinan';

        if (! $isOrganisasi && ! $isAdmin && ! $isPimpinan) {
            abort(403, 'Akses ditolak. Hanya Organisasi, admin, dan pimpinan yang dapat mengakses modul Organisasi.');
        }

        $this->organisasiAccess = [
            'full' => $isOrganisasi || $isAdmin,
            'readOnly' => $isPimpinan,
        ];
    }

    /**
     * Cek apakah akses tulis diizinkan.
     */
    protected function allowWrite(): void
    {
        if (! $this->organisasiAccess['full']) {
            abort(403, 'Akses ditolak. Hanya Organisasi dan admin yang dapat mengubah data organisasi.');
        }
    }

    // ==================== UNIT ORGANISASI ====================

    public function unitIndex(Request $request)
    {
        if (! ($this->organisasiAccess['full'] || $this->organisasiAccess['readOnly'])) {
            abort(403);
        }

        $units = UnitOrganisasi::with('parent')->orderBy('urutan', 'asc')->orderBy('nama', 'asc')->get();

        return view('organisasi.unit.index', compact('units'));
    }

    public function unitCreate()
    {
        $this->allowWrite();

        $units = UnitOrganisasi::orderBy('nama', 'asc')->get();

        return view('organisasi.unit.create', compact('units'));
    }

    public function unitStore(Request $request)
    {
        $this->allowWrite();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tipe' => ['required', 'string', 'in:pembina,pelaksana,pendukung'],
            'parent_id' => ['nullable', 'string', 'exists:unit_organisasi,id'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        UnitOrganisasi::create($validated);

        return redirect()->route('organisasi.unit.index')
            ->with('status', 'Unit organisasi berhasil ditambahkan.');
    }

    public function unitShow(UnitOrganisasi $unit)
    {
        if (! ($this->organisasiAccess['full'] || $this->organisasiAccess['readOnly'])) {
            abort(403);
        }

        $unit->load(['children', 'programs']);

        return view('organisasi.unit.show', compact('unit'));
    }

    public function unitEdit(UnitOrganisasi $unit)
    {
        $this->allowWrite();

        $units = UnitOrganisasi::where('id', '!=', $unit->id)->orderBy('nama', 'asc')->get();

        return view('organisasi.unit.edit', compact('unit', 'units'));
    }

    public function unitUpdate(Request $request, UnitOrganisasi $unit)
    {
        $this->allowWrite();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tipe' => ['required', 'string', 'in:pembina,pelaksana,pendukung'],
            'parent_id' => ['nullable', 'string', 'exists:unit_organisasi,id'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
        ]);

        // Validasi siklus: parent tidak boleh unit ini atau turunan dari unit ini
        if ($validated['parent_id'] !== null && $validated['parent_id'] === $unit->id) {
            back()->withErrors(['parent_id' => 'Unit tidak boleh menjadi parent dari diri sendiri.']);

            return back()->withInput();
        }

        if ($validated['parent_id'] !== null) {
            $parent = UnitOrganisasi::find($validated['parent_id']);
            if ($parent && $parent->isAncestorOf($unit)) {
                back()->withErrors(['parent_id' => 'Tidak dapat menetapkan unit sebagai parent dari turunannya (siklus).']);

                return back()->withInput();
            }
        }

        $unit->update($validated);

        return redirect()->route('organisasi.unit.show', $unit)
            ->with('status', 'Unit organisasi berhasil diperbarui.');
    }

    public function unitDestroy(UnitOrganisasi $unit)
    {
        $this->allowWrite();

        // Tidak boleh hapus unit yang masih memiliki children atau program
        if ($unit->children()->exists()) {
            back()->withErrors(['unit' => 'Tidak dapat menghapus unit yang masih memiliki unit turunan.']);

            return back();
        }

        if ($unit->programs()->exists()) {
            back()->withErrors(['unit' => 'Tidak dapat menghapus unit yang masih memiliki program pembinaan.']);

            return back();
        }

        $unit->delete();

        return redirect()->route('organisasi.unit.index')
            ->with('status', 'Unit organisasi berhasil dihapus.');
    }

    // ==================== PROGRAM PEMBINAAN ====================

    public function programIndex(Request $request)
    {
        if (! ($this->organisasiAccess['full'] || $this->organisasiAccess['readOnly'])) {
            abort(403);
        }

        $query = ProgramPembinaan::with('unit');

        $status = $request->query('status', '');
        if (in_array($status, ['draft', 'berjalan', 'selesai'], true)) {
            $query->where('status', $status);
        }

        $periodeMulai = $request->query('periode_mulai', '');
        if ($periodeMulai !== '') {
            $query->whereDate('periode_mulai', '>=', $periodeMulai);
        }

        $periodeSelesai = $request->query('periode_selesai', '');
        if ($periodeSelesai !== '') {
            $query->whereDate('periode_selesai', '<=', $periodeSelesai);
        }

        $programs = $query->latest()->paginate(10)->withQueryString();

        return view('organisasi.program.index', compact('programs', 'status', 'periodeMulai', 'periodeSelesai'));
    }

    public function programCreate()
    {
        $this->allowWrite();

        $units = UnitOrganisasi::orderBy('nama', 'asc')->get();

        return view('organisasi.program.create', compact('units'));
    }

    public function programStore(Request $request)
    {
        $this->allowWrite();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'unit_id' => ['required', 'string', 'exists:unit_organisasi,id'],
            'pembina' => ['required', 'string', 'max:255'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:draft,berjalan,selesai'],
            'target_sasaran' => ['nullable', 'integer', 'min:1'],
        ]);

        ProgramPembinaan::create($validated);

        return redirect()->route('organisasi.program.index')
            ->with('status', 'Program pembinaan berhasil ditambahkan.');
    }

    public function programShow(ProgramPembinaan $program)
    {
        if (! ($this->organisasiAccess['full'] || $this->organisasiAccess['readOnly'])) {
            abort(403);
        }

        $program->load('unit');

        return view('organisasi.program.show', compact('program'));
    }

    public function programEdit(ProgramPembinaan $program)
    {
        $this->allowWrite();

        $units = UnitOrganisasi::orderBy('nama', 'asc')->get();

        return view('organisasi.program.edit', compact('program', 'units'));
    }

    public function programUpdate(Request $request, ProgramPembinaan $program)
    {
        $this->allowWrite();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'unit_id' => ['required', 'string', 'exists:unit_organisasi,id'],
            'pembina' => ['required', 'string', 'max:255'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date', 'after_or_equal:periode_mulai'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'string', 'in:draft,berjalan,selesai'],
            'target_sasaran' => ['nullable', 'integer', 'min:1'],
        ]);

        $program->update($validated);

        return redirect()->route('organisasi.program.show', $program)
            ->with('status', 'Program pembinaan berhasil diperbarui.');
    }

    public function programDestroy(ProgramPembinaan $program)
    {
        $this->allowWrite();

        $program->delete();

        return redirect()->route('organisasi.program.index')
            ->with('status', 'Program pembinaan berhasil dihapus.');
    }
}
