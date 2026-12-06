<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk admin · SafeKid</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <meta name="theme-color" content="#062A20">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=3">
</head>
<body>
<div class="login-wrap">
    <form method="POST" action="{{ url('admin/login') }}" class="card login-card">
        @csrf
        <div class="login-brand">
            <img class="emblem" src="{{ asset('images/emblem.png') }}" alt="">
            <img class="wordmark" src="{{ asset('images/wordmark.png') }}" alt="SafeKid Parental Control">
        </div>
        <div>
            <h1>Masuk admin</h1>
            <p class="muted" style="margin:4px 0 0">Khusus pengelola sistem.</p>
        </div>

        @if ($errors->any())
            <div class="alert error" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Kata sandi</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <label style="display:flex;align-items:center;gap:8px;margin:0;font-weight:500">
            <input type="checkbox" name="remember" value="1"> Ingat saya
        </label>
        <button type="submit" class="btn primary">Masuk</button>
    </form>
</div>
</body>
</html>
