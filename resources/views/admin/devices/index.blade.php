@extends('admin.layout')
@section('title', 'Perangkat anak')

@section('content')
<div class="page-head">
    <div>
        <h1>Perangkat anak</h1>
        <p>Persetujuan perangkat dilakukan oleh kepala keluarga di aplikasi. Admin hanya bisa mencabut akses.</p>
    </div>
    <form method="GET" class="toolbar" role="search">
        <label for="q" class="sr-only">Cari perangkat</label>
        <input class="input" id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau model">
        <label for="status" class="sr-only">Status</label>
        <select class="input" id="status" name="status">
            <option value="">Semua status</option>
            <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
            <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
            <option value="revoked" @selected(request('status') === 'revoked')>Dicabut</option>
            <option value="released" @selected(request('status') === 'released')>Dilepas</option>
        </select>
        <button class="btn" type="submit">Filter</button>
    </form>
</div>

<section class="card">
    <div class="table-wrap">
        <table class="responsive">
            <thead>
            <tr>
                <th>Perangkat</th>
                <th>Anak</th>
                <th>Keluarga</th>
                <th>Status</th>
                <th>Baterai</th>
                <th>Terakhir aktif</th>
                <th><span class="sr-only">Aksi</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($devices as $d)
                <tr>
                    <td class="primary">
                        <div class="who">
                            <span class="avatar" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/></svg>
                            </span>
                            <div style="min-width:0">
                                <span style="font-weight:600">{{ $d->name }}</span>
                                <small>{{ trim($d->manufacturer.' '.$d->model) ?: '—' }}{{ $d->os_version ? ' · Android '.$d->os_version : '' }}</small>
                            </div>
                        </div>
                    </td>
                    <td data-label="Anak">{{ $d->child?->name ?? '—' }}</td>
                    <td data-label="Keluarga">
                        @if ($d->family)
                            <a href="{{ route('admin.families.show', $d->family) }}">{{ $d->family->name }}</a>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td data-label="Status">
                        <span>
                            @include('admin._device_status', ['status' => $d->status])
                            @if ($d->release_requested_at)
                                <small class="muted" style="display:block;margin-top:4px">Minta keluar {{ $d->release_requested_at->diffForHumans() }}</small>
                            @endif
                        </span>
                    </td>
                    <td data-label="Baterai">{{ $d->battery_level !== null ? $d->battery_level.'%' : '—' }}</td>
                    <td data-label="Terakhir aktif" class="muted">{{ $d->last_seen_at?->diffForHumans() ?? '—' }}</td>
                    <td class="actions">
                        @if ($d->status === 'approved')
                            <form method="POST" action="{{ route('admin.devices.revoke', $d) }}" class="inline-form"
                                  data-confirm="{{ $d->name }} milik {{ $d->child?->name ?? 'anak' }} akan keluar dari mode anak dan tidak terlindungi lagi sampai disambungkan ulang."
                                  data-confirm-title="Cabut akses perangkat ini?" data-confirm-ok="Cabut akses" data-confirm-tone="danger">
                                @csrf
                                <button class="btn sm danger" type="submit">Cabut</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $devices->links('admin._pagination') }}
</section>
@endsection
