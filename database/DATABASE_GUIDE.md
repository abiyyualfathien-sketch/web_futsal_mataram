# Panduan Database — FutsalKota Mataram

Database `futsalkota_mataram` terdiri dari 8 tabel utama yang saling berelasi secara erat menggunakan aturan constraint Foreign Key (FK) untuk menjaga integritas data dan mempermudah proses bisnis.

## Skema Relasi Tabel

### 1. `users`
Menyimpan informasi seluruh pengguna (Admin, Owner, Penyewa).
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `name` (VARCHAR) - Nama lengkap
- `email` (VARCHAR, UNIQUE) - Email login
- `password` (VARCHAR) - Hashed password (`password_hash()`)
- `phone` (VARCHAR) - Nomor telepon
- `role` (ENUM: 'admin', 'owner', 'user') - Hak akses pengguna
- `status` (ENUM: 'active', 'inactive') - Status akun keaktifan

### 2. `venues`
Menyimpan informasi tempat futsal (misal: Arena Futsal Cakranegara).
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `owner_id` (FK → `users.id` ON DELETE RESTRICT) - Pemilik tempat
- `venue_name` (VARCHAR)
- `address` (VARCHAR)
- `city` (VARCHAR) - Kota (default: Mataram)
- `description` (TEXT) - Info fasilitas
- `phone` (VARCHAR)
- `opening_time` (TIME)
- `closing_time` (TIME)
- `image` (VARCHAR) - Path foto venue
- `status` (ENUM: 'active', 'inactive')

### 3. `courts`
Menyimpan data lapangan di dalam suatu venue (satu venue bisa memiliki banyak lapangan).
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `venue_id` (FK → `venues.id` ON DELETE CASCADE)
- `court_name` (VARCHAR)
- `court_type` (VARCHAR) - Tipe permukaan (Vinyl, Rumput Sintetis, Interlock)
- `price_per_hour` (DECIMAL) - Harga sewa per jam
- `status` (ENUM: 'active', 'inactive')

### 4. `bookings`
Menyimpan transaksi pemesanan lapangan oleh penyewa.
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `booking_code` (VARCHAR, UNIQUE) - Kode sewa otomatis (FKM-YYYYMMDD-XXXX)
- `user_id` (FK → `users.id` ON DELETE RESTRICT) - Penyewa
- `venue_id` (FK → `venues.id` ON DELETE RESTRICT)
- `court_id` (FK → `courts.id` ON DELETE RESTRICT)
- `booking_date` (DATE)
- `start_time` (TIME)
- `end_time` (TIME)
- `duration` (INT UNSIGNED) - Durasi sewa (dalam jam)
- `total_price` (DECIMAL) - Total tagihan (durasi × price_per_hour)
- `payment_status` (ENUM: 'unpaid', 'waiting_confirmation', 'paid', 'rejected', 'refunded')
- `booking_status` (ENUM: 'pending', 'confirmed', 'cancelled', 'completed')
- `notes` (TEXT) - Catatan penyewa

### 5. `payments`
Menyimpan riwayat unggahan bukti pembayaran transaksi booking.
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `booking_id` (FK → `bookings.id` ON DELETE CASCADE)
- `payment_method` (VARCHAR) - Rekening tujuan transfer
- `amount` (DECIMAL) - Jumlah uang yang ditransfer
- `proof_image` (VARCHAR) - Path gambar struk/bukti
- `payment_date` (DATETIME)
- `status` (ENUM: 'pending', 'confirmed', 'rejected')
- `admin_note` (TEXT) - Catatan jika pembayaran ditolak

### 6. `blocked_schedules`
Menyimpan jadwal pemblokiran lapangan oleh Owner (misal: perbaikan lapangan).
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `court_id` (FK → `courts.id` ON DELETE CASCADE)
- `block_date` (DATE)
- `start_time` (TIME)
- `end_time` (TIME)
- `reason` (VARCHAR) - Alasan pemblokiran

### 7. `reviews`
Menyimpan ulasan dari penyewa untuk venue setelah sewa selesai.
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `user_id` (FK → `users.id` ON DELETE CASCADE)
- `venue_id` (FK → `venues.id` ON DELETE CASCADE)
- `booking_id` (FK → `bookings.id` ON DELETE SET NULL)
- `rating` (TINYINT CHECK 1-5)
- `comment` (TEXT)

### 8. `notifications`
Sistem notifikasi dalam aplikasi bagi semua pengguna.
- `id` (PK, INT UNSIGNED, AUTO_INCREMENT)
- `user_id` (FK → `users.id` ON DELETE CASCADE)
- `title` (VARCHAR)
- `message` (TEXT)
- `is_read` (TINYINT 1/0)
- `created_at` (TIMESTAMP)
