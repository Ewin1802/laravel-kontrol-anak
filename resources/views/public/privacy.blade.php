@extends('public.layout')
@section('title', 'Kebijakan privasi')

@section('content')
@php($email = config('safekid.support_email'))
<h1>Kebijakan Privasi SafeKid</h1>
<p class="meta">Berlaku sejak 6 Desember 2026 · {{ config('safekid.developer_name') }}</p>

<p>SafeKid adalah aplikasi kontrol orang tua (parental control) untuk membantu orang tua mengatur waktu layar
anak. Aplikasi ini dibuat khusus untuk orang tua yang mengawasi HP milik anaknya sendiri, dengan sepengetahuan anak.
SafeKid tidak boleh dipakai untuk memantau orang dewasa atau orang lain secara diam-diam.</p>

<h2>1. Data yang kami kumpulkan</h2>
<div class="table-wrap">
<table>
    <thead><tr><th>Data</th><th>Dari</th><th>Untuk apa</th></tr></thead>
    <tbody>
    <tr><td>Nama, email, no. HP (opsional), kata sandi (tersimpan terenkripsi), foto profil</td><td>Orang tua</td><td>Membuat dan mengamankan akun, menampilkan anggota keluarga</td></tr>
    <tr><td>Nama anak, tahun lahir (opsional), foto (opsional), batas waktu harian</td><td>Diisi orang tua</td><td>Mengatur jatah waktu layar setiap anak</td></tr>
    <tr><td>Merek, model, versi Android, persentase baterai, waktu terakhir aktif HP anak</td><td>HP anak</td><td>Menampilkan status HP anak kepada orang tua</td></tr>
    <tr><td>Nama aplikasi yang dibuka dan lamanya pemakaian per hari</td><td>HP anak</td><td>Menghitung jatah waktu, mengunci HP saat jatah habis, laporan untuk orang tua</td></tr>
    <tr><td>Permintaan tambahan waktu beserta alasan yang ditulis anak</td><td>HP anak</td><td>Diteruskan kepada orang tua untuk disetujui atau ditolak</td></tr>
    <tr><td>Status langganan SafeKid Premium (ID pesanan, masa berlaku)</td><td>Google Play</td><td>Membuka fitur Premium. Kami tidak menerima nomor kartu atau data pembayaran Anda.</td></tr>
    </tbody>
</table>
</div>

<h2>2. Data yang tidak kami kumpulkan</h2>
<ul>
    <li>Isi pesan, percakapan, foto, video, riwayat browser, atau isi layar di HP anak.</li>
    <li>Lokasi, kontak, log panggilan, SMS, mikrofon, atau kamera.</li>
    <li>Data iklan. SafeKid tidak menampilkan iklan dan tidak memakai SDK iklan.</li>
</ul>

<h2>3. Izin yang dipakai di HP anak</h2>
<ul>
    <li><b>Akses penggunaan</b>: mengetahui aplikasi apa yang sedang dibuka dan lamanya, untuk menghitung jatah.</li>
    <li><b>Tampilkan di atas aplikasi lain</b>: menampilkan layar kunci saat jatah habis atau HP dikunci orang tua.</li>
    <li><b>Layanan latar depan dan notifikasi</b>: pemantauan selalu terlihat lewat notifikasi "SafeKid aktif" yang tidak bisa disembunyikan.</li>
    <li><b>Mulai saat HP dinyalakan</b>: agar pemantauan tetap berjalan setelah HP dinyalakan ulang.</li>
</ul>
<p>Ikon SafeKid tetap terlihat di HP anak, dan anak dapat melihat jatah, sisa waktu, serta meminta tambahan waktu dari aplikasi.</p>

<h2>4. Siapa yang dapat melihat data</h2>
<ul>
    <li>Data anak hanya dapat dilihat oleh orang tua yang tergabung di keluarga yang sama.</li>
    <li>Administrator SafeKid dapat melihat data akun dan perangkat untuk dukungan teknis dan pencegahan penyalahgunaan.</li>
    <li>Kami <b>tidak menjual</b> dan <b>tidak membagikan</b> data kepada pihak ketiga untuk iklan atau pemasaran.</li>
    <li>Pembayaran Premium diproses oleh Google Play sesuai kebijakan privasi Google.</li>
    <li>Data dapat kami ungkapkan bila diwajibkan oleh hukum yang berlaku.</li>
</ul>

<h2>5. Penyimpanan dan keamanan</h2>
<ul>
    <li>Data disimpan di server kami di Indonesia dan dikirim melalui koneksi terenkripsi (HTTPS).</li>
    <li>Kata sandi disimpan dalam bentuk hash; token masuk tersimpan aman di perangkat.</li>
    <li>Laporan pemakaian aplikasi disimpan selama akun aktif dan dihapus bersama akun.</li>
</ul>

<h2>6. Data anak</h2>
<p>Data anak dimasukkan dan dikelola oleh orang tua atau wali. Dengan menyambungkan HP anak, orang tua menyatakan
bahwa ia berwenang atas anak dan HP tersebut. Anak dapat meminta keluar dari mode anak; permintaan itu memerlukan
persetujuan kepala keluarga.</p>

<h2>7. Hak Anda dan penghapusan data</h2>
<ul>
    <li>Melihat dan mengubah data: langsung di aplikasi (Keluarga dan data anak).</li>
    <li>Menghapus anak dan perangkatnya: kepala keluarga dapat menghapusnya di aplikasi.</li>
    <li>Menghapus akun dan seluruh data: lihat <a href="{{ route('delete-account') }}">halaman penghapusan akun</a>.</li>
</ul>

<h2>8. Perubahan kebijakan</h2>
<p>Bila kebijakan ini berubah, versi terbaru dipasang di halaman ini dengan tanggal berlaku yang baru.</p>

<h2>9. Kontak</h2>
<p>Pertanyaan tentang privasi: <a href="mailto:{{ $email }}">{{ $email }}</a></p>
@endsection
