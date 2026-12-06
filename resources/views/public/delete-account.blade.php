@extends('public.layout')
@section('title', 'Hapus akun')

@section('content')
@php($email = config('safekid.support_email'))
<h1>Menghapus akun SafeKid</h1>
<p class="meta">{{ config('safekid.developer_name') }} · aplikasi SafeKid (Kontrol orang tua)</p>

<h2>Cara 1: dari aplikasi (langsung)</h2>
<div class="step"><b class="n">1</b><p>Buka aplikasi SafeKid di HP orang tua dan masuk ke akun Anda.</p></div>
<div class="step"><b class="n">2</b><p>Buka tab <b>Keluarga</b>, gulir ke bawah, lalu tekan <b>Hapus akun</b>.</p></div>
<div class="step"><b class="n">3</b><p>Masukkan kata sandi untuk konfirmasi. Akun langsung dihapus.</p></div>

<h2>Cara 2: lewat email (tanpa aplikasi)</h2>
<p>Kirim email ke <a href="mailto:{{ $email }}?subject=Hapus%20akun%20SafeKid">{{ $email }}</a> dari alamat email
yang terdaftar, dengan judul <b>Hapus akun SafeKid</b>. Kami memprosesnya paling lambat 7 hari kerja dan
mengabarkan bila sudah selesai.</p>

<h2>Data yang dihapus</h2>
<ul>
    <li>Akun Anda: nama, email, no. HP, kata sandi, foto, dan semua sesi masuk.</li>
    <li>Bila Anda satu-satunya orang tua di keluarga: data keluarga, semua data anak, HP anak yang tersambung,
        laporan pemakaian aplikasi, dan permintaan tambahan waktu.</li>
    <li>Bila masih ada orang tua lain di keluarga: data anak tetap dipegang orang tua tersebut; peran kepala keluarga
        dipindahkan kepadanya.</li>
</ul>

<h2>Data yang disimpan sementara</h2>
<ul>
    <li>Catatan transaksi langganan (ID pesanan dan masa berlaku) dapat disimpan hingga 5 tahun bila diwajibkan
        peraturan perpajakan dan akuntansi.</li>
    <li>Salinan cadangan server terhapus otomatis paling lama 30 hari.</li>
</ul>

<h2>Langganan Premium</h2>
<p>Menghapus akun <b>tidak</b> menghentikan langganan Google Play. Batalkan langganan di
<b>Play Store › Profil › Pembayaran &amp; langganan › Langganan</b> agar tidak ditagih lagi.</p>
@endsection
