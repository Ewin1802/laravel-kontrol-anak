# Konsep SafeKid Premium — DISETUJUI (akan dipakai)

Status: **sudah dikerjakan** (6 Desember 2026). Lihat "Panduan Premium dan Rilis Play Store SafeKid.pdf".
Diputuskan: 6 Desember 2026.

## Keputusan

- **Tanpa iklan** sama sekali (tidak ada AdMob).
- Pendapatan dari **langganan bulanan SafeKid Premium**, dibayar lewat **Google Play Billing**
  (wajib menurut kebijakan pembayaran Google Play; transfer manual tidak dipakai).
- Langganan berlaku **per keluarga**: satu orang tua berlangganan, semua orang tua di keluarga itu ikut premium.

## Pembagian fitur

| Gratis | Premium (bulanan) |
|---|---|
| Jatah harian otomatis (mode Otomatis), jatah digabung semua HP anak | Mode **Kunci** (kunci sekarang) |
| Anak minta tambahan waktu, orang tua setujui/tolak | Mode **Bebas** |
| Tambah / reset waktu | **Dipakai orang tua** per HP |
| Laporan pemakaian, banyak anak dan HP | |

## Alur

1. Orang tua tanpa premium menekan Kunci / Bebas / Dipakai orang tua → halaman **SafeKid Premium**
   (harga, periode, cara berhenti) → tombol **Berlangganan** → lembar pembayaran Google Play.
2. Setelah bayar, aplikasi mengirim purchase token ke server → server memverifikasi ke
   Google Play Developer API → isi `families.premium_until` (+ simpan data langganan).
3. Perpanjangan / pembatalan / gagal bayar diterima server lewat Real-time Developer
   Notifications (Pub/Sub). Saat langganan berakhir: fitur premium terkunci lagi, dan anak yang
   sedang di mode Kunci/Bebas atau HP yang "Dipakai orang tua" kembali ke Otomatis.
4. Server menolak perubahan mode/dipakai orang tua dari keluarga yang tidak premium
   (tidak bisa diakali dari aplikasi).
5. Panel admin: lihat status langganan per keluarga; beri premium **gratis** manual
   (penguji, keluarga sendiri, promo). Tidak ada penerimaan uang di luar Google.
6. Opsional: masa coba gratis (misalnya 7 hari) diatur di Play Console.

## Rancangan teknis (ringkas)

- Tabel `families`: `premium_until` (timestamp, null = tidak premium), `premium_source`
  (`play` | `admin`). Tabel `subscriptions`: family_id, user_id, product_id, purchase_token,
  order_id, status, expires_at, auto_renewing, raw payload. (Digabung ke migration create.)
- API: `GET /me` menyertakan `family.premium` + `premium_until`; `POST /billing/verify`
  (purchase token); endpoint webhook RTDN (dilindungi).
- Flutter: paket `in_app_purchase`; halaman Premium; tombol premium menampilkan gembok bila belum premium.
- Laravel: pustaka Google API client + service account (kunci JSON disimpan di server, di luar git).

## Yang disiapkan pemilik aplikasi

- Akun merchant di Play Console.
- Produk langganan, misalnya `safekid_premium_monthly`, beserta harga.
- Service account Google Cloud yang ditautkan ke Play Console (izin melihat data keuangan/pesanan).
- Upload ke jalur **internal testing** dan daftarkan akun penguji lisensi untuk uji pembayaran.
- Perhitungkan potongan biaya layanan Google saat menentukan harga.
