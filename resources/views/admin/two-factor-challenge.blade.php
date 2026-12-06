<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi dua langkah · SafeKid</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <meta name="theme-color" content="#062A20">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=3">
</head>
<body>
<div class="login-wrap">
    <div class="card login-card">
        <div class="login-brand"><img class="emblem" src="{{ asset('images/emblem.png') }}" alt="SafeKid" style="width:72px;height:72px"></div>
        <div>
            <h1>Verifikasi dua langkah</h1>
            <p class="muted" style="margin:4px 0 0">Masukkan kode 6 digit dari aplikasi autentikator.</p>
        </div>

        @if ($errors->any())
            <div class="alert error" role="alert">Kode tidak valid. Coba lagi.</div>
        @endif

        <form method="POST" action="{{ url('admin/two-factor-challenge') }}" style="display:flex;flex-direction:column;gap:14px">
            @csrf
            <div class="field">
                <label for="code">Kode autentikator</label>
                <input class="input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" autofocus style="letter-spacing:6px;font-size:18px">
            </div>
            <button type="submit" class="btn primary">Verifikasi</button>
        </form>

        <details>
            <summary class="muted" style="cursor:pointer">Pakai kode cadangan</summary>
            <form method="POST" action="{{ url('admin/two-factor-challenge') }}" style="display:flex;flex-direction:column;gap:14px;margin-top:12px">
                @csrf
                <div class="field">
                    <label for="recovery_code">Kode cadangan</label>
                    <input class="input" id="recovery_code" name="recovery_code" autocomplete="off">
                </div>
                <button type="submit" class="btn">Masuk dengan kode cadangan</button>
            </form>
        </details>
    </div>
</div>
</body>
</html>
