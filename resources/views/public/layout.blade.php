<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#062A20">
    <title>@yield('title') · SafeKid</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=3">
    <style>
        .doc { max-width: 820px; margin: 0 auto; padding: 36px clamp(16px, 4vw, 32px) 64px; }
        .doc-head { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 6px; margin-bottom: 26px; }
        .doc-head img.emblem { width: 84px; height: 84px; filter: drop-shadow(0 10px 24px rgba(0,0,0,.4)); }
        .doc-head img.wordmark { width: min(240px, 70%); }
        .doc .card { padding: clamp(20px, 4vw, 34px); }
        .doc h1 { margin-bottom: 6px; }
        .doc h2 { margin: 28px 0 10px; font-size: 18px; color: var(--gold); }
        .doc p, .doc li { color: #DDE9E3; line-height: 1.75; }
        .doc ul, .doc ol { padding-left: 22px; }
        .doc li { margin-bottom: 6px; }
        .doc .meta { color: var(--muted); font-size: 13px; }
        .doc table { min-width: 0; margin-top: 8px; }
        .doc td, .doc th { vertical-align: top; }
        .doc footer { text-align: center; color: var(--muted); font-size: 12px; margin-top: 26px; }
        .step { display: flex; gap: 14px; margin: 14px 0; }
        .step b.n { flex-shrink: 0; width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; color: var(--gold-ink); background: linear-gradient(135deg, var(--gold-hi), var(--gold), var(--gold-lo)); }
    </style>
</head>
<body>
<div class="doc">
    <div class="doc-head">
        <img class="emblem" src="{{ asset('images/emblem.png') }}" alt="">
        <img class="wordmark" src="{{ asset('images/wordmark.png') }}" alt="SafeKid Parental Control">
    </div>
    <article class="card">
        @yield('content')
    </article>
    <footer>
        © {{ date('Y') }} {{ config('safekid.developer_name') }} ·
        <a href="{{ route('privacy') }}">Kebijakan privasi</a> ·
        <a href="{{ route('delete-account') }}">Hapus akun</a>
    </footer>
</div>
</body>
</html>
