<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title') | INKLUSIA</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        body { margin: 0; font-family: Nunito, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; background: linear-gradient(180deg, #cfe6ff, #f3f8ff); color: #1d2b53; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 1rem; }
        main { max-width: 520px; text-align: center; background: #fff; border: 2px solid #dbe5f5; border-radius: 28px; padding: 2.5rem 2rem; box-shadow: 0 18px 44px rgba(29,43,83,.14); }
        .code { font-size: 4rem; font-weight: 800; color: #2f5bd3; margin: 0; line-height: 1; }
        h1 { font-size: 1.5rem; margin: .5rem 0; }
        p { color: #4a5a63; line-height: 1.6; }
        a { display: inline-block; margin-top: 1rem; background: #ffcd3c; color: #1d2b53; padding: .7rem 1.4rem; border-radius: 999px; text-decoration: none; font-weight: 800; box-shadow: 0 4px 0 #e0a800; }
        a:focus-visible { outline: 3px solid #ffbf47; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <div aria-hidden="true">{!! \App\Support\Illustration::render('mascot', '', null, 'width:120px;height:auto') !!}</div>
        <p class="code" aria-hidden="true">@yield('code')</p>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <a href="{{ url('/') }}">Kembali ke beranda</a>
    </main>
</body>
</html>
