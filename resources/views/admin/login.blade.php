<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk admin · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="login-wrap">
    <form method="POST" action="{{ url('admin/login') }}" class="card login-card">
        @csrf
        <div class="brand" style="padding:0">
            <span class="brand-mark" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            </span>
            {{ config('app.name') }}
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
