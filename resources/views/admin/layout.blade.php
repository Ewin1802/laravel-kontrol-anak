<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            </span>
            {{ config('app.name') }}
        </div>
        <nav class="nav" aria-label="Menu admin">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg>Dasbor</a>
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Orang tua</a>
            <a href="{{ route('admin.families.index') }}" class="{{ request()->routeIs('admin.families.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 4 6"/></svg>Keluarga</a>
            <a href="{{ route('admin.devices.index') }}" class="{{ request()->routeIs('admin.devices.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/></svg>Perangkat anak</a>
        </nav>
        <div class="sidebar-foot">
            <span>Masuk sebagai {{ auth()->user()->name }}</span>
            <a href="{{ route('admin.security') }}">Keamanan akun</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn sm">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="content">
        @php
            $statusText = [
            'password-updated' => 'Kata sandi berhasil diganti.',
            'two-factor-authentication-enabled' => 'Pindai kode QR, lalu masukkan kode dari aplikasi autentikator.',
            'two-factor-authentication-confirmed' => 'Verifikasi dua langkah aktif.',
            'two-factor-authentication-disabled' => 'Verifikasi dua langkah dimatikan.',
            'recovery-codes-generated' => 'Kode cadangan baru sudah dibuat.',
            ];
        @endphp
        @if (session('status'))
            <div class="alert" role="status">{{ $statusText[session('status')] ?? session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert error" role="alert">{{ $errors->first() }}</div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
