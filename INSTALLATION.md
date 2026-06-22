# Panduan Instalasi — FutsalKota Mataram

Ikuti langkah-langkah di bawah ini untuk menjalankan project FutsalKota Mataram di komputer lokal Anda menggunakan XAMPP (Windows).

## Prasyarat

1. **XAMPP** terinstal (direkomendasikan PHP versi 7.4 ke atas atau PHP 8.x).
2. Browser modern (Chrome, Edge, Firefox, dll).

## Langkah-Langkah Instalasi

### 1. Salin File Project
Pindahkan atau ekstrak folder project ini ke dalam direktori `htdocs` XAMPP Anda.
- Jalur default Windows: `C:\xampp\htdocs\futsal`

### 2. Jalankan Apache & MySQL
1. Buka **XAMPP Control Panel**.
2. Klik tombol **Start** pada modul **Apache** dan **MySQL** hingga indikator berwarna hijau.

### 3. Import Database
1. Buka browser dan akses **phpMyAdmin** di: `http://localhost/phpmyadmin`
2. Klik tab **SQL** di bagian atas.
3. Buka file database yang terletak di `c:\xampp\htdocs\futsal\database\futsalkota_mataram.sql`.
4. Salin seluruh isi file SQL tersebut, tempelkan ke kolom SQL phpMyAdmin, lalu klik tombol **Go** (Kirim).
5. Database `futsalkota_mataram` dan tabel-tabelnya akan otomatis terbuat beserta data contoh (seed data).

### 4. Konfigurasi Koneksi (Opsional)
Jika Anda menggunakan setelan username/password database MySQL yang berbeda dari bawaan XAMPP (default: user `root` tanpa password), Anda dapat mengubah konfigurasinya di file:
- [database.php](file:///c:/xampp/htdocs/futsal/config/database.php)

### 5. Akses Website
Buka browser Anda dan kunjungi tautan berikut:
- URL Utama: `http://localhost/futsal`

---

## Informasi Kredensial Default (Data Contoh)

Sistem telah dilengkapi dengan data contoh untuk masing-masing peran pengguna dengan password bawaan yang sama:

- **Password Default Semua Akun**: `password123`

| Peran (Role) | Email | Deskripsi |
|---|---|---|
| **Admin** | `admin@futsalkota.com` | Mengelola seluruh platform & approval pembayaran |
| **Owner 1** | `owner1@futsalkota.com` | Mengelola "Arena Futsal Cakranegara" & "Mataram Futsal Center" |
| **Owner 2** | `owner2@futsalkota.com` | Mengelola "Galaxy Futsal Ampenan" |
| **User 1** | `user1@futsalkota.com` | Akun penyewa atas nama Rizky Pratama |
| **User 2** | `user2@futsalkota.com` | Akun penyewa atas nama Andi Saputra |
