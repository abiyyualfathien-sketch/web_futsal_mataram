# FutsalKota Mataram — Sistem Booking Lapangan Futsal

Website sistem booking lapangan futsal untuk wilayah Kota Mataram, Lombok. Sistem ini dirancang untuk memudahkan penyewa mencari lapangan, memeriksa ketersediaan jadwal secara real-time, melakukan pemesanan, dan mengunggah bukti pembayaran, serta memberikan akses dashboard khusus bagi Pemilik Venue (Owner) dan Administrator.

## Fitur Utama

- **Penyewa (User)**:
  - Cari venue futsal area Mataram dengan filter wilayah dan harga.
  - Cek ketersediaan jadwal secara real-time via visual slot grid.
  - Booking slot jadwal dan terhindar dari double booking (menggunakan database transaction).
  - Unggah bukti pembayaran transfer bank.
  - Cetak invoice bukti penyewaan.
  - Kelola notifikasi status booking.

- **Pemilik Lapangan (Owner)**:
  - Dashboard statistik pendapatan lunas, total booking, dan performa lapangan.
  - Edit informasi detail venue & jam operasional.
  - CRUD lapangan (tambah, edit, nonaktifkan, hapus lapangan).
  - Manajemen booking masuk (konfirmasi lunas / tolak bukti pembayaran).
  - Blokir jadwal lapangan (maintenance, libur hari raya, event turnamen).
  - Laporan pendapatan per periode dengan grafik / tabel rincian transaksi.

- **Administrator (Admin)**:
  - Dashboard statistik platform terpusat (seluruh user, owner, venue, omset).
  - Manajemen peran (role) pengguna (User <-> Owner <-> Admin) & status keaktifan akun.
  - CRUD semua venue dan lapangan di platform.
  - Kontrol transaksi pembayaran & pembatalan darurat booking global.
  - Rekapitulasi laporan keuangan seluruh platform.

## Struktur Direktori

```
/futsal
  /admin        - Halaman dashboard administrator
  /assets       - File CSS, JS, Gambar, dan Icon
  /config       - Konfigurasi database & global variables
  /database     - Skema SQL & seed data default
  /includes     - Template layout header, navbar, footer, auth, dan helper functions
  /owner        - Halaman dashboard pemilik venue
  /public       - Halaman publik (pencarian venue, detail, API check)
  /uploads      - Folder penyimpanan gambar (venues, payments)
  /user         - Halaman dashboard penyewa (booking, history, invoice)
  index.php     - Landing page
  login.php     - Halaman login
  register.php  - Halaman pendaftaran
  logout.php    - Logout handler
```

## Cara Instalasi

Silakan baca panduan lengkap di [INSTALLATION.md](file:///c:/xampp/htdocs/futsal/INSTALLATION.md).

## Detail Database

Silakan baca panduan skema dan relasi tabel di [DATABASE_GUIDE.md](file:///c:/xampp/htdocs/futsal/DATABASE_GUIDE.md).

## Alur Pengguna

Silakan baca diagram alur proses bisnis aplikasi di [USER_FLOW.md](file:///c:/xampp/htdocs/futsal/USER_FLOW.md).
