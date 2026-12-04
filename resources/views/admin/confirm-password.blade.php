<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Konfirmasi kata sandi · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="login-wrap">
    <form method="POST" action="{{ url('admin/user/confirm-password') }}" class="card login-card">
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
