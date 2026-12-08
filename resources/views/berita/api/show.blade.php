<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $berita->judul }} - Genta</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/daisyui@4.12.10/dist/full.min.css" rel="stylesheet" />
</head>
<body class="bg-base-200 text-base-content min-h-screen">
    <nav class="navbar bg-base-content text-base-content px-4 py-3 shadow">
        <div class="navbar-start">
            <a href="/" class="btn btn-ghost btn-circle">
                <x-heroicon name="arrow-left" class="w-5 h-5" />
            </a>
        </div>
        <div class="navbar-center">
            <a class="btn btn-ghost text-xl font-bold">Genta</a>
        </div>
    </nav>

    <div class="max-w-3xl mx-auto py-8 px-4">
        <article class="card bg-base-100 shadow-xl border border-base-content/10">
            @if ($berita->gambar)
                <img src="{{ Storage::url($berita->gambar) }}"
                     alt="{{ $berita->judul }}"
                     class="w-full h-64 object-cover" />
            @endif

            <div class="card-body">
                <div class="flex items-center gap-4 mb-4">
                    <span class="badge badge-success">Published</span>
                    <span class="text-xs text-base-content/60">{{ $berita->author?->name ?? 'Admin' }}</span>
                    <span class="text-xs text-base-content/60">{{ $berita->published_at->format('d M Y H:i') }}</span>
                </div>

                <h1 class="text-3xl font-bold mb-4">{{ $berita->judul }}</h1>

                <div class="prose prose-lg max-w-none text-base-content mb-8">
                    {!! $berita->isi !!}
                </div>

                <p class="text-xs text-base-content/50 italic">
                    Slug: {{ $berita->slug }}
                </p>
            </div>
        </article>
    </div>
</body>
</html>
