<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BeritaController extends Controller
{
    /**
     * Berita CRUD untuk divisi Humas (web, butuh login + izin module.berita)
     * dan API publik read-only (tanpa auth).
     */
    public function index(Request $request)
    {
        $this->authorizeBerita();

        $query = Berita::query()->with('author')
            ->orderBy('published_at', 'desc')
            ->orderBy('created_at', 'desc');

        $status = $request->query('status', '');
        if ($status === 'draft' || $status === 'published') {
            $query->where('status', $status);
        }

        $beritas = $query->paginate(10)->withQueryString();

        return view('humas.berita.index', compact('beritas', 'status'));
    }

    public function create()
    {
        $this->authorizeBerita();

        return view('humas.berita.create');
    }

    public function store(Request $request)
    {
        $this->authorizeBerita();

        $validated = $this->validateBerita($request);

        $gambar = null;
        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar')->store('berita', 'public');
        }

        $status = $validated['status'] ?? 'draft';
        $publishedAt = $status === 'published' ? now() : null;

        $berita = Berita::create(array_merge($validated, [
            'gambar' => $gambar,
            'author_id' => auth()->id(),
            'published_at' => $publishedAt,
        ]));

        return redirect()->route('ruang.humas.berita.show', $berita)
            ->with('status', 'Berita berhasil dibuat.');
    }

    public function show(Berita $berita)
    {
        $this->authorizeBerita();

        return view('humas.berita.show', compact('berita'));
    }

    public function edit(Berita $berita)
    {
        $this->authorizeBerita();

        return view('humas.berita.edit', compact('berita'));
    }

    public function update(Request $request, Berita $berita)
    {
        $this->authorizeBerita();

        $validated = $this->validateBerita($request, $berita->id);

        $gambar = $berita->gambar;
        if ($request->hasFile('gambar')) {
            if ($berita->gambar) {
                Storage::disk('public')->delete($berita->gambar);
            }
            $gambar = $request->file('gambar')->store('berita', 'public');
        }

        $status = $validated['status'] ?? $berita->status;
        $publishedAt = $status === 'published' ? now() : null;

        $berita->update(array_merge($validated, [
            'gambar' => $gambar,
            'published_at' => $publishedAt,
        ]));

        return redirect()->route('ruang.humas.berita.show', $berita)
            ->with('status', 'Berita berhasil diperbarui.');
    }

    public function destroy(Berita $berita)
    {
        $this->authorizeBerita();

        if ($berita->gambar) {
            Storage::disk('public')->delete($berita->gambar);
        }
        $berita->delete();

        return redirect()->route('ruang.humas.berita.index')
            ->with('status', 'Berita berhasil dihapus.');
    }

    /**
     * Publikasi read-only: daftar berita published + paginasi (tanpa auth).
     */
    public function apiIndex(Request $request)
    {
        $beritas = Berita::published()
            ->with('author:id,name')
            ->orderBy('published_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('berita.api.index', compact('beritas'));
    }

    /**
     * Publikasi read-only: detail berita published berdasarkan slug (tanpa auth).
     */
    public function apiShow(string $slug)
    {
        $berita = Berita::published()->with('author')->where('slug', $slug)->firstOrFail();

        return view('berita.api.show', compact('berita'));
    }

    /**
     * Gate: admin boleh semua; non-admin perlu izin module.berita.
     */
    protected function authorizeBerita(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->isAdmin() && ! $user->hasModulePermission('module.berita'))) {
            abort(403, 'Akses ditolak. Izin modul Berita diperlukan.');
        }
    }

    /**
     * Validasi input berita (create/update).
     */
    protected function validateBerita(Request $request, ?string $exceptId = null): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('beritas', 'slug')->ignore($exceptId)],
            'ringkasan' => ['nullable', 'string'],
            'isi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
        ]);
    }
}
