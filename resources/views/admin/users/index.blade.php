@extends('admin.layout')
@section('title', 'Orang tua')

@section('content')
<div class="page-head">
    <div>
        <h1>Orang tua</h1>
        <p>Pendaftaran disetujui otomatis. Nonaktifkan akun bila ada penyalahgunaan.</p>
    </div>
    <form method="GET" class="toolbar" role="search">
        <label for="q" class="muted" style="position:absolute;left:-9999px">Cari</label>
        <input class="input" id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama, email, atau no. HP">
        <label for="status" style="position:absolute;left:-9999px">Status</label>
        <select class="input" id="status" name="status">
            <option value="">Semua status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="suspended" @selected(request('status') === 'suspended')>Nonaktif</option>
        </select>
        <button class="btn" type="submit">Cari</button>
    </form>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Orang tua</th>
                <th>Keluarga</th>
                <th>Peran</th>
                <th>Status</th>
                <th>Terdaftar</th>
                <th><span style="position:absolute;left:-9999px">Aksi</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>
                        <div class="who">
                            @include('admin._avatar', ['model' => $u])
                            <div>
                                <a href="{{ route('admin.users.show', $u) }}" style="color:var(--text);font-weight:600">{{ $u->name }}</a>
                                <small>{{ $u->email }}{{ $u->phone ? ' · '.$u->phone : '' }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        @if ($u->family)
                            <a href="{{ route('admin.families.show', $u->family) }}">{{ $u->family->name }}</a>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if ($u->family && (int) $u->family->head_user_id === (int) $u->id)
                            <span class="pill head">Kepala keluarga</span>
                        @else
                            <span class="pill neutral">Anggota</span>
                        @endif
                    </td>
                    <td><span class="pill {{ $u->status }}">{{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="muted">{{ $u->created_at->format('d M Y') }}</td>
                    <td style="text-align:right"><a class="btn sm" href="{{ route('admin.users.show', $u) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $users->links('admin._pagination') }}
</section>
@endsection
