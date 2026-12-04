@extends('admin.layout')
@section('title', 'Perangkat anak')

@section('content')
<div class="page-head">
    <div>
        <h1>Perangkat anak</h1>
        <p>Persetujuan perangkat dilakukan oleh kepala keluarga di aplikasi. Admin hanya bisa mencabut akses.</p>
    </div>
    <form method="GET" class="toolbar" role="search">
        <label for="q" style="position:absolute;left:-9999px">Cari perangkat</label>
        <input class="input" id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau model">
        <label for="status" style="position:absolute;left:-9999px">Status</label>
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
        <table>
            <thead>
            <tr>
                <th>Perangkat</th>
                <th>Anak</th>
                <th>Keluarga</th>
                <th>Status</th>
                <th>Baterai</th>
                <th>Terakhir aktif</th>
                <th><span style="position:absolute;left:-9999px">Aksi</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($devices as $d)
                <tr>
                    <td>
                        <span style="font-weight:600">{{ $d->name }}</span>
                        <small class="muted" style="display:block">{{ trim($d->manufacturer.' '.$d->model) ?: '—' }}{{ $d->os_version ? ' · Android '.$d->os_version : '' }}</small>
                    </td>
                    <td>{{ $d->child?->name ?? '—' }}</td>
                    <td>
                        @if ($d->family)
                            <a href="{{ route('admin.families.show', $d->family) }}">{{ $d->family->name }}</a>
                        @endif
                    </td>
                    <td>
                        @include('admin._device_status', ['status' => $d->status])
                        @if ($d->release_requested_at)
                            <small class="muted" style="display:block;margin-top:4px">Minta keluar {{ $d->release_requested_at->diffForHumans() }}</small>
                        @endif
                    </td>
                    <td>{{ $d->battery_level !== null ? $d->battery_level.'%' : '—' }}</td>
                    <td class="muted">{{ $d->last_seen_at?->diffForHumans() ?? '—' }}</td>
                    <td style="text-align:right">
                        @if ($d->status === 'approved')
                            <form method="POST" action="{{ route('admin.devices.revoke', $d) }}" class="inline-form"
                                  onsubmit="return confirm('Cabut akses perangkat ini?')">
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
