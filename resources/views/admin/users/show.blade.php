@extends('admin.layout')
@section('title', $user->name)

@section('content')
<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.users.index') }}">← Orang tua</a>
        <h1 style="margin-top:6px">{{ $user->name }}</h1>
    </div>
    <div class="toolbar">
        @if ($user->isActive())
            <form method="POST" action="{{ route('admin.users.suspend', $user) }}" class="inline-form"
                  data-confirm="{{ $user->name }} tidak bisa masuk lagi dan aplikasi orang tuanya otomatis keluar. Anda bisa mengaktifkannya kembali kapan saja."
                  data-confirm-title="Nonaktifkan akun ini?" data-confirm-ok="Nonaktifkan" data-confirm-tone="danger">
                @csrf
                <button class="btn danger" type="submit">Nonaktifkan akun</button>
            </form>
        @else
            <form method="POST" action="{{ route('admin.users.activate', $user) }}" class="inline-form"
                  data-confirm="{{ $user->name }} bisa masuk lagi ke aplikasi orang tua." data-confirm-title="Aktifkan kembali?" data-confirm-ok="Aktifkan">
                @csrf
                <button class="btn primary" type="submit">Aktifkan kembali</button>
            </form>
        @endif
    </div>
</div>

<section class="card">
    <div class="profile">
        @include('admin._avatar', ['model' => $user, 'size' => 'lg'])
        <div style="flex:1;min-width:240px">
            <div class="kv">
                <div><span>Email</span>{{ $user->email }}</div>
                <div><span>No. HP</span>{{ $user->phone ?? '—' }}</div>
                <div><span>Status</span><span class="pill {{ $user->status }}">{{ $user->isActive() ? 'Aktif' : 'Nonaktif' }}</span></div>
                <div><span>Peran</span>{{ $user->isHeadOfFamily() ? 'Kepala keluarga' : 'Anggota keluarga' }}</div>
                <div><span>Terdaftar</span>{{ $user->created_at->format('d M Y H:i') }}</div>
                <div><span>Terakhir masuk</span>{{ $user->last_login_at?->diffForHumans() ?? '—' }}</div>
            </div>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.users.photo', $user) }}" enctype="multipart/form-data" class="toolbar" style="margin-top:18px"
          data-confirm="Foto profil {{ $user->name }} akan diganti dengan file yang dipilih." data-confirm-title="Ganti foto?" data-confirm-ok="Unggah">
        @csrf
        <label for="photo" style="margin:0">Ganti foto</label>
        <input id="photo" class="input" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required style="padding-top:8px">
        <button class="btn sm" type="submit">Unggah</button>
    </form>
</section>

@if ($user->family)
    <section class="card">
        <div class="card-head">
            <h2>{{ $user->family->name }}</h2>
            <a href="{{ route('admin.families.show', $user->family) }}">Buka keluarga</a>
        </div>
        <p class="muted" style="margin-top:0">
            @if ($user->family->isPremium())
                <span class="pill premium">Premium s.d. {{ $user->family->premium_until->format('d M Y') }}</span> ·
            @endif
            {{ $user->family->members->count() }} orang tua · {{ $user->family->children->count() }} anak ·
            {{ $user->family->children->sum(fn ($c) => $c->devices->count()) }} perangkat
        </p>
    </section>
@endif
@endsection
