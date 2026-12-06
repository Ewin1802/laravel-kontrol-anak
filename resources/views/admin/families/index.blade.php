@extends('admin.layout')
@section('title', 'Keluarga')

@section('content')
<div class="page-head">
    <div>
        <h1>Keluarga</h1>
        <p>Satu keluarga bisa berisi beberapa orang tua dan beberapa anak. SafeKid Premium berlaku per keluarga.</p>
    </div>
    <form method="GET" class="toolbar" role="search">
        <label for="q" class="sr-only">Cari keluarga</label>
        <input class="input" id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama keluarga">
        <label for="premium" class="sr-only">Premium</label>
        <select class="input" id="premium" name="premium">
            <option value="">Semua paket</option>
            <option value="1" @selected(request('premium') === '1')>Premium</option>
            <option value="0" @selected(request('premium') === '0')>Gratis</option>
        </select>
        <button class="btn" type="submit">Cari</button>
    </form>
</div>

<section class="card">
    <div class="table-wrap">
        <table class="responsive">
            <thead>
            <tr>
                <th>Keluarga</th>
                <th>Kepala keluarga</th>
                <th>Paket</th>
                <th>Orang tua</th>
                <th>Anak</th>
                <th>Perangkat</th>
                <th>Dibuat</th>
                <th><span class="sr-only">Aksi</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($families as $f)
                <tr>
                    <td class="primary"><a href="{{ route('admin.families.show', $f) }}" style="color:var(--text);font-weight:600;font-size:15px">{{ $f->name }}</a></td>
                    <td data-label="Kepala keluarga">
                        @if ($f->head)
                            <div class="who">
                                @include('admin._avatar', ['model' => $f->head])
                                <span>{{ $f->head->name }}</span>
                            </div>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td data-label="Paket">
                        @if ($f->isPremium())
                            <span class="pill premium" title="Sampai {{ $f->premium_until->format('d M Y H:i') }}">Premium · {{ $f->premium_until->format('d M') }}</span>
                        @else
                            <span class="pill neutral">Gratis</span>
                        @endif
                    </td>
                    <td data-label="Orang tua">{{ $f->members_count }}</td>
                    <td data-label="Anak">{{ $f->children_count }}</td>
                    <td data-label="Perangkat">{{ $f->devices_count }}</td>
                    <td data-label="Dibuat" class="muted">{{ $f->created_at->format('d M Y') }}</td>
                    <td class="actions"><a class="btn sm" href="{{ route('admin.families.show', $f) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $families->links('admin._pagination') }}
</section>
@endsection
