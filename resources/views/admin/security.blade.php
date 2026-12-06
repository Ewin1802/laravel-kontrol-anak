@extends('admin.layout')
@section('title', 'Keamanan akun')

@section('content')
@php($user = auth()->user())
<div class="page-head">
    <div>
        <h1>Keamanan akun</h1>
        <p>Ganti kata sandi dan aktifkan verifikasi dua langkah untuk akun admin.</p>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <div class="card-head"><h2>Ganti kata sandi</h2></div>
        <form method="POST" action="{{ route('user-password.update') }}" style="display:flex;flex-direction:column;gap:14px">
            @csrf
            @method('PUT')
            @if ($errors->updatePassword->any())
                <div class="alert error" role="alert">{{ $errors->updatePassword->first() }}</div>
            @endif
            <div class="field">
                <label for="current_password">Kata sandi saat ini</label>
                <input class="input" id="current_password" type="password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="field">
                <label for="password">Kata sandi baru</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
            </div>
            <div class="field">
                <label for="password_confirmation">Ulangi kata sandi baru</label>
                <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button class="btn primary" type="submit">Simpan kata sandi</button>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Verifikasi dua langkah</h2>
            @if ($user->two_factor_confirmed_at)
                <span class="pill active">Aktif</span>
            @else
                <span class="pill neutral">Belum aktif</span>
            @endif
        </div>

        @if (! $user->two_factor_secret)
            <p class="muted" style="margin-top:0">Setelah aktif, setiap login admin meminta kode 6 digit dari aplikasi autentikator (Google Authenticator, Microsoft Authenticator, dan sejenisnya).</p>
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button class="btn primary" type="submit">Aktifkan</button>
            </form>

        @elseif (! $user->two_factor_confirmed_at)
            <p class="muted" style="margin-top:0">1. Pindai kode QR ini dengan aplikasi autentikator.</p>
            <div style="background:#F3F1EC;padding:14px;border-radius:14px;display:inline-block">{!! $user->twoFactorQrCodeSvg() !!}</div>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="toolbar" style="margin-top:16px">
                @csrf
                <label for="code" style="margin:0">2. Masukkan kode</label>
                <input class="input" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required style="width:140px;letter-spacing:4px">
                <button class="btn primary" type="submit">Konfirmasi</button>
            </form>
            @if ($errors->confirmTwoFactorAuthentication->any())
                <div class="alert error" role="alert" style="margin-top:12px">Kode salah. Coba lagi.</div>
            @endif

        @else
            <p class="muted" style="margin-top:0">Simpan kode cadangan ini di tempat aman. Setiap kode hanya bisa dipakai sekali bila HP autentikator hilang.</p>
            <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;font-family:ui-monospace,monospace;margin-bottom:16px">
                @foreach ($user->recoveryCodes() as $code)
                    <span style="padding:8px 10px;border:1px solid var(--line);border-radius:10px">{{ $code }}</span>
                @endforeach
            </div>
            <div class="toolbar">
                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="inline-form">
                    @csrf
                    <button class="btn sm" type="submit">Buat kode cadangan baru</button>
                </form>
                <form method="POST" action="{{ route('two-factor.disable') }}" class="inline-form"
                      data-confirm="Login admin tidak lagi meminta kode dari aplikasi autentikator. Akun jadi kurang aman."
                      data-confirm-title="Matikan verifikasi dua langkah?" data-confirm-ok="Matikan" data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <button class="btn sm danger" type="submit">Matikan</button>
                </form>
            </div>
        @endif
    </section>
</div>
@endsection
