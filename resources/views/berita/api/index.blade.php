<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berita - Genta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" />
</head>
<body class="bg-base-200 text-base-content min-h-screen">
    <nav class="navbar bg-base-content text-base-content px-4 py-3 shadow">
        <div class="navbar-start">
            <div class="dropdown">
                <div tabindex="0" role="button" class="btn btn-ghost btn-circle">
                    <x-heroicon name="menu" class="w-6 h-6" />
                </div>
            </div>
        </div>
        <div class="navbar-center">
            <a class="btn btn-ghost text-xl font-bold">Genta</a>
        </div>
    </nav>

    <div class="max-w-4xl mx-auto py-8 px-4">
        <h1 class="text-3xl font-bold mb-6">Berita</h1>

        @if ($beritas->count())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($beritas as $berita)
                    <div class="card bg-base-100 shadow-sm border border-base-content/10">
                        @if ($berita->gambar)
                            <img src="{{ Storage::url($berita->gambar) }}"
                                 alt="{{ $berita->judul }}"
                                 class="w-full h-48 object-cover" />
                        @endif
                        <div class="card-body">
                            <h2 class="card-title">{{ $berita->judul }}</h2>
                            <p>{{ $berita->ringkasan }}</p>
                            <div class="justify-between">
                                <a href="{{ route('api.berita.show', $berita->slug) }}"
                                   class="btn btn-primary btn-sm">Baca Selengkapnya</a>
                            </div>
                            <div class="text-xs text-base-content/60 mt-2">
                                {{ $berita->published_at->format('d M Y H:i') }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex justify-center mt-8">
                {{ $beritas->links() }}
            </div>
        @else
            <div class="text-center py-20">
                <p class="text-base-content/60">Belum ada berita yang dipublikasikan.</p>
            </div>
        @endif
    </div>
</body>
</html>
