@php($size = $size ?? '')
@if ($model->photo_url)
    <img src="{{ $model->photo_url }}" alt="Foto {{ $model->name }}" class="avatar {{ $size }}">
@else
    <span class="avatar {{ $size }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($model->name, 0, 1)) }}</span>
@endif
