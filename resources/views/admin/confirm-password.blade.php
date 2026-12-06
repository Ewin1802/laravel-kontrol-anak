<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Konfirmasi kata sandi · SafeKid</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <meta name="theme-color" content="#062A20">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=3">
</head>
<body>
<div class="login-wrap">
    <form method="POST" action="{{ url('admin/user/confirm-password') }}" class="card login-card">
        <div class="login-brand"><img class="emblem" src="{{ asset('images/emblem.png') }}" alt="SafeKid" style="width:72px;height:72px"></div>
        @csrf
        <div>
            <h1>Konfirmasi kata sandi</h1>
            <p class="muted" style="margin:4px 0 0">Demi keamanan, masukkan kata sandi Anda sebelum melanjutkan.</p>
        </div>

        @if ($errors->any())
            <div class="alert error" role="alert">Kata sandi salah.</div>
        @endif

        <div class="field">
            <label for="password">Kata sandi</label>
            <input class="input" id="password" type="password" name="password" required autofocus autocomplete="current-password">
        </div>
        <button type="submit" class="btn primary">Lanjutkan</button>
    </form>
</div>
</body>
</html>
