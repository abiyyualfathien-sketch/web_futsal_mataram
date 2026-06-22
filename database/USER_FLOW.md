# Panduan Alur Pengguna (User Flow) — FutsalKota Mataram

Berikut adalah alur bisnis utama bagi masing-masing peran (role) di platform booking futsal ini.

## 1. Alur Transaksi Penyewa (User Flow)

```mermaid
graph TD
    A[Pengunjung Web] --> B{Sudah Login?}
    B -- Tidak --> C[Daftar Akun / Login]
    B -- Ya --> D[Cari Lapangan / Cari Venue]
    C --> D
    D --> E[Lihat Detail Venue & Pilih Lapangan]
    E --> F[Cek Ketersediaan Jadwal & Pilih Jam]
    F --> G[Konfirmasi Booking]
    G --> H[Booking Berhasil Dibuat: Status Pending/Unpaid]
    H --> I[Transfer Uang ke Rekening & Upload Bukti Bayar]
    I --> J[Menunggu Konfirmasi Status: Waiting Confirmation]
    J --> K{Diverifikasi Owner/Admin?}
    K -- Disetujui --> L[Status: Paid & Confirmed - Silakan Datang & Bermain!]
    K -- Ditolak --> M[Status: Rejected - Pelanggan Diinfokan untuk Upload Ulang]
```

---

## 2. Alur Kerja Pemilik Lapangan (Owner Flow)

```mermaid
graph TD
    A[Login Owner] --> B[Dashboard Statistik Pendapatan & Lapangan]
    B --> C{Pilih Menu}
    C --> D[Kelola Lapangan]
    D --> D1[Tambah Lapangan / Edit Lapangan / Set Status Aktif-Nonaktif]
    
    C --> E[Manajemen Booking Masuk]
    E --> E1[Lihat Gambar Bukti Transfer Pelanggan]
    E1 --> E2{Valid?}
    E2 -- Ya --> E3[Klik Setujui - Booking Berubah Lunas & Konfirmasi]
    E2 -- Tidak --> E4[Klik Tolak & Tulis Catatan Penolakan]
    
    C --> F[Liburkan Jadwal]
    F --> F1[Tutup Lapangan pada Tanggal & Jam Tertentu - Misal: Maintenance]
    
    C --> G[Laporan Omset]
    G --> G1[Filter Tanggal & Cetak Rekap Pendapatan Lunas]
```

---

## 3. Alur Kerja Administrator (Admin Flow)

```mermaid
graph TD
    A[Login Admin] --> B[Dashboard Global Platform]
    B --> C{Pilih Menu}
    
    C --> D[Kelola Semua User]
    D --> D1[Ubah Peran Akun: User <-> Owner]
    D1 --> D2[Blokir / Aktifkan Status Akun Pengguna]
    
    C --> E[Kelola Semua Venue & Lapangan]
    E --> E1[Tambah Venue Baru & Pasangkan ke Akun Owner]
    E1 --> E2[CRUD Lapangan di Venue Manapun]
    
    C --> F[Pantau Transaksi Global]
    F --> F1[Cek / Batalkan / Setujui Pembayaran Pengguna Sistem]
    
    C --> G[Cetak Laporan Keuangan Platform]
```
