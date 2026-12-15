<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') · @yield('title')</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: ui-sans-serif, system-ui, sans-serif; background: #f8f7f4; color: #1c1917; }
        main { text-align: center; padding: 2rem; }
        .code { font-size: 4rem; font-weight: 700; line-height: 1; color: #e50000; }
        h1 { font-size: 1.25rem; margin: .75rem 0 .25rem; }
        p { color: #57534e; max-width: 28rem; margin: 0 auto 1.5rem; }
        a { color: #e50000; }
    </style>
</head>
<body>
    <main>
        <div class="code">@yield('code')</div>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
