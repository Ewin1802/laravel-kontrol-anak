@extends('admin.layout')
@section('title', 'Orang tua')

@section('content')
<div class="page-head">
    <div>
        <h1>Orang tua</h1>
        <p>Pendaftaran disetujui otomatis. Nonaktifkan akun bila ada penyalahgunaan.</p>
    </div>
    <form method="GET" class="toolbar" role="search">
        <label for="q" class="sr-only">Cari</label>
        <input class="input" id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama, email, atau no. HP">
        <label for="status" class="sr-only">Status</label>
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
        <table class="responsive">
            <thead>
            <tr>
                <th>Orang tua</th>
                <th>Keluarga</th>
                <th>Peran</th>
                <th>Status</th>
                <th>Terdaftar</th>
                <th><span class="sr-only">Aksi</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td class="primary">
                        <div class="who">
                            @include('admin._avatar', ['model' => $u])
                            <div style="min-width:0">
                                <a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a>
                                <small>{{ $u->email }}{{ $u->phone ? ' · '.$u->phone : '' }}</small>
                            </div>
                        </div>
                    </td>
                    <td data-label="Keluarga">
                        @if ($u->family)
                            <span>
                                <a href="{{ route('admin.families.show', $u->family) }}">{{ $u->family->name }}</a>
                                @if ($u->family->isPremium())<span class="pill premium" style="margin-left:6px">Premium</span>@endif
                            </span>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td data-label="Peran">
                        @if ($u->family && (int) $u->family->head_user_id === (int) $u->id)
                            <span class="pill head">Kepala keluarga</span>
                        @else
                            <span class="pill neutral">Anggota</span>
                        @endif
                    </td>
                    <td data-label="Status"><span class="pill {{ $u->status }}">{{ $u->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td data-label="Terdaftar" class="muted">{{ $u->created_at->format('d M Y') }}</td>
                    <td class="actions"><a class="btn sm" href="{{ route('admin.users.show', $u) }}">Detail</a></td>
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
