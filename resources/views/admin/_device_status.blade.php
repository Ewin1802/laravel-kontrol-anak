@php($labels = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revoked' => 'Dicabut', 'released' => 'Dilepas'])
<span class="pill {{ $status }}">{{ $labels[$status] ?? $status }}</span>
