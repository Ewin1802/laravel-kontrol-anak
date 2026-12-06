@extends('admin.layout')
@section('title', $family->name)

@section('content')
@php
    $premium = $family->isPremium();
    $source = $family->premiumSource();
@endphp
<div class="page-head">
    <div>
        <a class="back" href="{{ route('admin.families.index') }}">← Keluarga</a>
        <h1 style="margin-top:6px">{{ $family->name }}</h1>
        <p>Kode undangan: <strong style="letter-spacing:2px;color:var(--text)">{{ $family->invite_code }}</strong></p>
    </div>
</div>

{{-- SafeKid Premium --}}
<section class="card {{ $premium ? 'premium-card' : '' }}">
    <div class="card-head">
        <div class="who">
            <span class="crown" aria-hidden="true" @unless($premium) style="background:rgba(167,224,198,.12);color:var(--muted);box-shadow:none" @endunless>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z"/></svg>
            </span>
            <div>
                <h2>SafeKid Premium</h2>
                <small>
                    @if ($premium)
                        Aktif sampai {{ $family->premium_until->translatedFormat('d F Y, H:i') }}
                        · {{ $source === 'play' ? 'langganan Google Play' : 'pemberian admin' }}
                    @else
                        Belum premium · Kunci, Bebas, dan Dipakai orang tua terkunci
                    @endif
                </small>
            </div>
        </div>
        @if ($premium)
            <span class="pill premium">Premium</span>
        @else
            <span class="pill neutral">Gratis</span>
        @endif
    </div>

    <div class="grid-2" style="margin-top:6px">
        <div>
            <label for="days">Beri Premium gratis</label>
            <form method="POST" action="{{ route('admin.families.premium.grant', $family) }}" class="toolbar"
                  data-confirm="Keluarga {{ $family->name }} mendapat semua fitur Premium tanpa membayar selama durasi yang dipilih. Pakai hanya untuk penguji, keluarga sendiri, atau promo."
                  data-confirm-title="Beri Premium gratis?" data-confirm-ok="Beri Premium" data-confirm-icon="crown">
                @csrf
                <select class="input" id="days" name="days">
                    <option value="7">7 hari</option>
                    <option value="30" selected>30 hari</option>
                    <option value="90">90 hari</option>
                    <option value="365">1 tahun</option>
                </select>
                <input class="input" name="note" maxlength="160" placeholder="Catatan (misalnya: penguji)" style="flex:1 1 180px">
                <button class="btn primary" type="submit">Beri</button>
            </form>
            @if ($family->admin_premium_until && $family->admin_premium_until->isFuture())
                <p class="muted" style="margin:10px 0 0;font-size:13px">
                    Pemberian admin sampai {{ $family->admin_premium_until->format('d M Y') }}{{ $family->admin_premium_note ? ' · '.$family->admin_premium_note : '' }}.
                </p>
                <form method="POST" action="{{ route('admin.families.premium.revoke', $family) }}" style="margin-top:10px"
                      data-confirm="Pemberian Premium dari admin dicabut. Bila tidak ada langganan Google Play, semua anak kembali ke mode Otomatis."
                      data-confirm-title="Cabut Premium gratis?" data-confirm-ok="Cabut" data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <button class="btn sm danger" type="submit">Cabut pemberian admin</button>
                </form>
            @endif
        </div>
        <div>
            <label>Riwayat langganan Google Play</label>
            @forelse ($family->subscriptions as $s)
                <div class="list-row">
                    <div style="flex:1;min-width:0">
                        <span style="font-weight:600">{{ $s->product_id }}</span>
                        @if ($s->test_purchase)<span class="pill neutral" style="margin-left:6px">Uji</span>@endif
                        <small class="muted" style="display:block">
                            {{ $s->user?->name ?? '—' }} · {{ $s->order_id ?? 'tanpa order ID' }}
                            · s.d. {{ $s->expires_at?->format('d M Y') ?? '—' }}{{ $s->auto_renewing ? ' · perpanjang otomatis' : '' }}
                        </small>
                    </div>
                    <span class="pill {{ $s->isEntitled() ? 'active' : 'neutral' }}">{{ $s->stateLabel() }}</span>
                </div>
            @empty
                <p class="muted" style="margin:0">Belum ada pembelian dari Google Play.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="card">
    <div class="card-head"><h2>Orang tua</h2></div>
    @foreach ($family->members as $m)
        <div class="list-row">
            @include('admin._avatar', ['model' => $m])
            <div class="who" style="flex:1;min-width:0;display:block">
                <a href="{{ route('admin.users.show', $m) }}">{{ $m->name }}</a>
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
                    <small>
                        {{ $child->birth_year ? 'Lahir '.$child->birth_year.' · ' : '' }}batas {{ intdiv($child->daily_limit_minutes, 60) }}j {{ $child->daily_limit_minutes % 60 }}m per hari
                        · mode {{ ['auto' => 'Otomatis', 'free' => 'Bebas', 'locked' => 'Kunci'][$child->effectiveTimeMode()] ?? 'Otomatis' }}
                    </small>
                </div>
            </div>
            @if ($child->devices->isEmpty())
                <p class="muted" style="margin:0 0 0 52px">Belum ada perangkat.</p>
            @else
                <div class="table-wrap">
                    <table class="responsive">
                        <thead>
                        <tr><th>Perangkat</th><th>Status</th><th>Disetujui oleh</th><th>Terakhir aktif</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($child->devices as $d)
                            <tr>
                                <td class="primary">{{ $d->name }} <small class="muted">{{ trim($d->manufacturer.' '.$d->model) }}</small>
                                    @if ($d->isParentUseActive())<span class="pill pending" style="margin-left:6px">Dipakai orang tua</span>@endif
                                </td>
                                <td data-label="Status">@include('admin._device_status', ['status' => $d->status])</td>
                                <td data-label="Disetujui oleh">{{ $d->approver?->name ?? '—' }}</td>
                                <td data-label="Terakhir aktif" class="muted">{{ $d->last_seen_at?->diffForHumans() ?? '—' }}</td>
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
