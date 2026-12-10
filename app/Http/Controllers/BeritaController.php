<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BeritaController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Berita::class, 'berita');
    }

    public function index()
    {
        $query = Berita::query()->with('author:id,name')->latest();

        $status = request('status');
        if (in_array($status, ['draft', 'published'])) {
            $query->where('status', $status);
        } elseif (! auth()->user()->hasRole('humas')) {
            $query->published();
        }

        $beritas = $query->paginate(10)->withQueryString();

        return view('humas.berita.index', compact('beritas'));
    }

    public function create()
    {
        abort_unless(auth()->user()->hasRole('humas'), 403);

        return view('humas.berita.create');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Berita::class);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('beritas', 'slug')],
            'ringkasan' => ['nullable', 'string'],
            'isi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
        ]);

        $gambar = null;
        if ($request->hasFile('gambar')) {
            $gambar = $request->file('gambar')->store('berita', 'public');
        }

        $publishedAt = $validated['status'] === 'published' ? now() : null;

        Berita::create(array_merge($validated, [
            'gambar' => $gambar,
            'author_id' => auth()->id(),
            'published_at' => $publishedAt,
        ]));

        return redirect()->route('humas.berita.index')->with('status', 'Berita berhasil dibuat.');
    }

    public function show(Berita $berita)
    {
        if ($berita->status !== 'published' && ! auth()->user()->hasRole('humas')) {
            abort(403);
        }

        $berita->load('author:id,name');

        return view('humas.berita.show', compact('berita'));
    }

    public function edit(Berita $berita)
    {
        $this->authorize('update', $berita);

        return view('humas.berita.edit', compact('berita'));
    }

    public function update(Request $request, Berita $berita)
    {
        $this->authorize('update', $berita);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('beritas', 'slug')->ignore($berita->id)],
            'ringkasan' => ['nullable', 'string'],
            'isi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
        ]);

        $gambar = $berita->gambar;
        if ($request->hasFile('gambar')) {
            if ($berita->gambar) {
                Storage::disk('public')->delete($berita->gambar);
            }
            $gambar = $request->file('gambar')->store('berita', 'public');
        }

        $publishedAt = $validated['status'] === 'published' ? now() : null;

        $berita->update(array_merge($validated, [
            'gambar' => $gambar,
            'published_at' => $publishedAt,
        ]));

        return redirect()->route('humas.berita.index')->with('status', 'Berita berhasil diperbarui.');
    }

    public function destroy(Berita $berita)
    {
        $this->authorize('delete', $berita);

        if ($berita->gambar) {
            Storage::disk('public')->delete($berita->gambar);
        }
        $berita->delete();

        return redirect()->route('humas.berita.index')->with('status', 'Berita berhasil dihapus.');
    }
}
