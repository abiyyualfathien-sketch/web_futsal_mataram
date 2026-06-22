<?php
/**
 * FutsalKota Mataram - Database Configuration
 * Menggunakan PDO untuk keamanan prepared statement
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'futsalkota_mataram');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Base URL - sesuaikan dengan hosting
define('BASE_URL', '/futsal');

// Upload paths
define('UPLOAD_VENUE', __DIR__ . '/../uploads/venues/');
define('UPLOAD_PAYMENT', __DIR__ . '/../uploads/payments/');

// Max upload size (2MB)
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);

// Allowed image types
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp']);

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Jangan tampilkan detail error di production
    error_log("Database Connection Error: " . $e->getMessage());
    die('<div style="text-align:center;padding:50px;font-family:sans-serif;">
        <h2>⚠️ Koneksi Database Gagal</h2>
        <p>Pastikan MySQL/MariaDB sudah berjalan dan database <strong>' . DB_NAME . '</strong> sudah dibuat.</p>
        <p>Lihat <code>config/database.php</code> untuk konfigurasi.</p>
    </div>');
}
