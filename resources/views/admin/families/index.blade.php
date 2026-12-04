@extends('admin.layout')
@section('title', 'Keluarga')

@section('content')
<div class="page-head">
    <div>
        <h1>Keluarga</h1>
        <p>Satu keluarga bisa berisi beberapa orang tua dan beberapa anak.</p>
    </div>
    <form method="GET" class="toolbar" role="search">
        <label for="q" style="position:absolute;left:-9999px">Cari keluarga</label>
        <input class="input" id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama keluarga">
        <button class="btn" type="submit">Cari</button>
    </form>
</div>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Keluarga</th>
                <th>Kepala keluarga</th>
                <th>Orang tua</th>
                <th>Anak</th>
                <th>Perangkat</th>
                <th>Dibuat</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($families as $f)
                <tr>
                    <td><a href="{{ route('admin.families.show', $f) }}" style="color:var(--text);font-weight:600">{{ $f->name }}</a></td>
                    <td>
                        @if ($f->head)
                            <div class="who">
                                @include('admin._avatar', ['model' => $f->head])
                                <span>{{ $f->head->name }}</span>
                            </div>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                    <td>{{ $f->members_count }}</td>
                    <td>{{ $f->children_count }}</td>
                    <td>{{ $f->devices_count }}</td>
                    <td class="muted">{{ $f->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Tidak ada data.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $families->links('admin._pagination') }}
</section>
@endsection
