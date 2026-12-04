@extends('admin.layout')
@section('title', $family->name)

@section('content')
<div class="page-head">
    <div>
        <a href="{{ route('admin.families.index') }}">← Keluarga</a>
        <h1 style="margin-top:6px">{{ $family->name }}</h1>
        <p>Kode undangan: <strong style="letter-spacing:2px">{{ $family->invite_code }}</strong></p>
    </div>
</div>

<section class="card">
    <div class="card-head"><h2>Orang tua</h2></div>
    @foreach ($family->members as $m)
        <div class="who" style="padding:10px 0;border-top:1px solid var(--line)">
            @include('admin._avatar', ['model' => $m])
            <div style="flex:1">
                <a href="{{ route('admin.users.show', $m) }}" style="color:var(--text);font-weight:600">{{ $m->name }}</a>
                <small>{{ $m->email }}</small>
            </div>
            @if ((int) $m->id === (int) $family->head_user_id)
                <span class="pill head">Kepala keluarga</span>
            @else
                <span class="pill neutral">Anggota</span>
            @endif
        </div>
    @endforeach
</section>

<section class="card">
    <div class="card-head"><h2>Anak &amp; perangkat</h2></div>
    @forelse ($family->children as $child)
        <div class="child-block">
            <div class="who" style="margin-bottom:10px">
                @include('admin._avatar', ['model' => $child])
                <div>
                    <span style="font-weight:600">{{ $child->name }}</span>
                    <small>{{ $child->birth_year ? 'Lahir '.$child->birth_year.' · ' : '' }}batas {{ intdiv($child->daily_limit_minutes, 60) }}j {{ $child->daily_limit_minutes % 60 }}m per hari</small>
                </div>
            </div>
            @if ($child->devices->isEmpty())
                <p class="muted" style="margin:0 0 0 50px">Belum ada perangkat.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr><th>Perangkat</th><th>Status</th><th>Disetujui oleh</th><th>Terakhir aktif</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($child->devices as $d)
                            <tr>
                                <td>{{ $d->name }} <small class="muted">{{ trim($d->manufacturer.' '.$d->model) }}</small></td>
                                <td>@include('admin._device_status', ['status' => $d->status])</td>
                                <td>{{ $d->approver?->name ?? '—' }}</td>
                                <td class="muted">{{ $d->last_seen_at?->diffForHumans() ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @empty
        <p class="empty">Belum ada anak yang didaftarkan.</p>
    @endforelse
</section>
@endsection
