<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#062A20">
    <title>@yield('title', 'Admin') · SafeKid</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=3">
</head>
<body>
@php
    $menu = [
        ['admin.dashboard', 'admin.dashboard', 'Dasbor', '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/>'],
        ['admin.users.index', 'admin.users.*', 'Orang tua', '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'],
        ['admin.families.index', 'admin.families.*', 'Keluarga', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 4 6"/>'],
        ['admin.devices.index', 'admin.devices.*', 'Perangkat anak', '<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/>'],
        ['admin.security', 'admin.security', 'Keamanan akun', '<path d="M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>'],
    ];
@endphp

{{-- Bilah atas (HP) --}}
<header class="topbar">
    <a class="brand" href="{{ route('admin.dashboard') }}">
        <img src="{{ asset('images/emblem.png') }}" alt="">
        <span><b>SafeKid</b><small>Admin</small></span>
    </a>
    <button class="menu-btn" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false" data-menu-toggle>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
    </button>
</header>
<div class="scrim" data-menu-close></div>

<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('admin.dashboard') }}">
            <img src="{{ asset('images/emblem.png') }}" alt="SafeKid">
            <span><b>SafeKid</b><small>Panel admin</small></span>
        </a>
        <nav class="nav" aria-label="Menu admin">
            @foreach ($menu as [$route, $pattern, $label, $icon])
                <a href="{{ route($route) }}" data-tip="{{ $label }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}"
                   @if (request()->routeIs($pattern)) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">{!! $icon !!}</svg>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="sidebar-foot">
            <div class="who">
                @include('admin._avatar', ['model' => auth()->user()])
                <div style="min-width:0"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->email }}</small></div>
            </div>
            <form method="POST" action="{{ route('logout') }}"
                  data-confirm="Anda akan keluar dari panel admin." data-confirm-title="Keluar?" data-confirm-ok="Keluar">
                @csrf
                <button type="submit" class="btn sm block">Keluar</button>
            </form>
        </div>
        <div class="rail-foot">
            <form method="POST" action="{{ route('logout') }}"
                  data-confirm="Anda akan keluar dari panel admin." data-confirm-title="Keluar?" data-confirm-ok="Keluar">
                @csrf
                <button type="submit" class="btn sm" aria-label="Keluar" title="Keluar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 4h4v16h-4M10 17l5-5-5-5M15 12H3"/></svg>
                </button>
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
            $flash = session('status') ? ($statusText[session('status')] ?? session('status')) : null;
        @endphp
        {{-- Cadangan bila JavaScript mati; dengan JavaScript pesan tampil sebagai dialog. --}}
        <noscript>
            @if ($flash)<div class="alert" role="status">{{ $flash }}</div>@endif
            @if ($errors->any())<div class="alert error" role="alert">{{ $errors->first() }}</div>@endif
        </noscript>

        @yield('content')
    </main>
</div>

{{-- Dialog premium: konfirmasi & hasil tindakan --}}
<div class="modal" id="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-text" hidden>
    <div class="modal-card tone-gold" id="modal-card">
        <div class="modal-orb" id="modal-orb" aria-hidden="true"></div>
        <h3 id="modal-title"></h3>
        <p id="modal-text"></p>
        <div class="modal-actions">
            <button type="button" class="btn" id="modal-cancel">Batal</button>
            <button type="button" class="btn primary" id="modal-ok">Lanjutkan</button>
        </div>
    </div>
</div>

<script>
(() => {
    const icons = {
        warning: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/></svg>',
        question: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/></svg>',
        success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
        error: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5h.01"/></svg>',
        crown: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z"/></svg>',
    };
    const modal = document.getElementById('modal');
    const card = document.getElementById('modal-card');
    const orb = document.getElementById('modal-orb');
    const title = document.getElementById('modal-title');
    const text = document.getElementById('modal-text');
    const ok = document.getElementById('modal-ok');
    const cancel = document.getElementById('modal-cancel');
    let onOk = null;
    let lastFocus = null;

    function open({tone = 'gold', icon = 'question', heading, message, okLabel = 'Lanjutkan', cancelLabel = 'Batal', showCancel = true, okClass = 'primary', action = null}) {
        lastFocus = document.activeElement;
        card.className = 'modal-card tone-' + tone;
        orb.innerHTML = icons[icon] || icons.question;
        title.textContent = heading;
        text.textContent = message || '';
        text.hidden = !message;
        ok.textContent = okLabel;
        ok.className = 'btn ' + okClass;
        cancel.textContent = cancelLabel;
        cancel.hidden = !showCancel;
        onOk = action;
        modal.hidden = false;
        requestAnimationFrame(() => modal.classList.add('open'));
        (showCancel ? cancel : ok).focus();
    }
    function close() {
        modal.classList.remove('open');
        setTimeout(() => { modal.hidden = true; }, 200);
        onOk = null;
        if (lastFocus) lastFocus.focus();
    }
    ok.addEventListener('click', () => { const fn = onOk; close(); if (fn) fn(); });
    cancel.addEventListener('click', close);
    modal.addEventListener('click', e => { if (e.target === modal) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.hidden) close(); });

    // Konfirmasi untuk form ber-atribut data-confirm.
    document.addEventListener('submit', e => {
        const form = e.target;
        if (!form.matches('form[data-confirm]') || form.dataset.confirmed === '1') return;
        e.preventDefault();
        const danger = form.dataset.confirmTone === 'danger';
        open({
            tone: danger ? 'danger' : (form.dataset.confirmTone || 'gold'),
            icon: form.dataset.confirmIcon || (danger ? 'warning' : 'question'),
            heading: form.dataset.confirmTitle || 'Lanjutkan?',
            message: form.dataset.confirm,
            okLabel: form.dataset.confirmOk || 'Lanjutkan',
            okClass: danger ? 'danger-solid' : 'primary',
            action: () => { form.dataset.confirmed = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); },
        });
    }, true);

    // Menu laci (HP).
    const toggle = document.querySelector('[data-menu-toggle]');
    const setNav = open => {
        document.body.classList.toggle('nav-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    toggle && toggle.addEventListener('click', () => setNav(!document.body.classList.contains('nav-open')));
    document.querySelectorAll('[data-menu-close]').forEach(el => el.addEventListener('click', () => setNav(false)));

    // Hasil tindakan dari server.
    @if ($flash)
        open({tone: 'success', icon: 'success', heading: 'Berhasil', message: @json($flash), okLabel: 'Mengerti', showCancel: false});
    @elseif ($errors->any())
        open({tone: 'danger', icon: 'error', heading: 'Belum berhasil', message: @json($errors->first()), okLabel: 'Tutup', showCancel: false, okClass: 'danger-solid'});
    @endif
})();
</script>
</body>
</html>
