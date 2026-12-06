@extends('admin.layout')
@section('title', 'Dasbor')

@section('content')
<div class="page-head">
    <div>
        <h1>Dasbor</h1>
        <p>Ringkasan pengguna dan perangkat per {{ now()->translatedFormat('d F Y, H:i') }}</p>
    </div>
</div>

<div class="stats">
    <div class="card stat">
        <span class="stat-label">Orang tua terdaftar</span>
        <span class="stat-value">{{ number_format($stats['parents']) }}</span>
        <span class="stat-sub">+{{ $stats['parents_today'] }} hari ini · {{ $stats['suspended'] }} nonaktif</span>
    </div>
    <div class="card stat">
        <span class="stat-label">Keluarga</span>
        <span class="stat-value">{{ number_format($stats['families']) }}</span>
        <span class="stat-sub">{{ number_format($stats['children']) }} anak terdaftar</span>
    </div>
    <div class="card stat">
        <span class="stat-label">Perangkat aktif</span>
        <span class="stat-value">{{ number_format($stats['devices_approved']) }}</span>
        <span class="stat-sub">{{ $stats['devices_online'] }} online 15 menit terakhir</span>
    </div>
    <div class="card stat gold">
        <span class="orb" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z"/></svg></span>
        <span class="stat-label">Keluarga Premium</span>
        <span class="stat-value">{{ number_format($stats['premium']) }}</span>
        <span class="stat-sub">dari {{ number_format($stats['families']) }} keluarga</span>
    </div>
    <div class="card stat">
        <span class="stat-label">Menunggu kepala keluarga</span>
        <span class="stat-value">{{ number_format($stats['devices_pending']) }}</span>
        <span class="stat-sub">perangkat belum disetujui</span>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <div class="card-head">
            <h2>Pendaftar terbaru</h2>
            <a href="{{ route('admin.users.index') }}">Lihat semua</a>
        </div>
        @forelse ($latestUsers as $u)
            <div class="list-row">
                @include('admin._avatar', ['model' => $u])
                <div style="flex:1;min-width:0">
                    <a href="{{ route('admin.users.show', $u) }}" style="color:var(--text);font-weight:600">{{ $u->name }}</a>
                    <small>{{ $u->family?->name ?? '—' }} · {{ $u->created_at->diffForHumans() }}</small>
                </div>
                <span class="pill {{ $u->status }}">{{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
        @empty
            <p class="empty">Belum ada pendaftar.</p>
        @endforelse
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Perangkat menunggu persetujuan</h2>
            <a href="{{ route('admin.devices.index', ['status' => 'pending']) }}">Lihat semua</a>
        </div>
        @forelse ($pendingDevices as $d)
            <div class="list-row">
                <span class="avatar" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/></svg>
                </span>
                <div style="flex:1;min-width:0">
                    <span style="font-weight:600">{{ $d->name }}</span>
                    <small>{{ $d->child?->name }} · {{ $d->family?->name }} · {{ $d->created_at->diffForHumans() }}</small>
                </div>
                @include('admin._device_status', ['status' => $d->status])
            </div>
        @empty
            <p class="empty">Tidak ada perangkat yang menunggu.</p>
        @endforelse
    </section>
</div>
@endsection
