<?php
/**
 * FutsalKota Mataram - Helper Functions
 */

/**
 * Redirect ke URL
 */
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit;
}

/**
 * Redirect ke URL absolut
 */
function redirectAbsolute($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Get dan hapus flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Render alert dari flash message
 */
function renderFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'];
        $message = htmlspecialchars($flash['message']);
        $icon = match($type) {
            'success' => 'bi-check-circle-fill',
            'danger'  => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            'info'    => 'bi-info-circle-fill',
            default   => 'bi-info-circle-fill'
        };
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi ' . $icon . ' me-2"></i>
                <div>' . $message . '</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>';
    }
}

/**
 * Check apakah user sudah login
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function currentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role'  => $_SESSION['user_role']
    ];
}

/**
 * Get current user ID
 */
function currentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 */
function currentUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Format harga Rupiah
 */
function formatRupiah($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

/**
 * Format tanggal Indonesia
 */
function formatDate($date) {
    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    
    $timestamp = strtotime($date);
    $dayName = $days[date('w', $timestamp)];
    $day = date('j', $timestamp);
    $month = $months[(int)date('n', $timestamp)];
    $year = date('Y', $timestamp);
    
    return "$dayName, $day $month $year";
}

/**
 * Format waktu
 */
function formatTime($time) {
    return date('H:i', strtotime($time));
}

/**
 * Format datetime
 */
function formatDateTime($datetime) {
    return formatDate($datetime) . ' ' . date('H:i', strtotime($datetime));
}

/**
 * Time ago
 */
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    
    if ($diff->y > 0) return $diff->y . ' tahun lalu';
    if ($diff->m > 0) return $diff->m . ' bulan lalu';
    if ($diff->d > 0) return $diff->d . ' hari lalu';
    if ($diff->h > 0) return $diff->h . ' jam lalu';
    if ($diff->i > 0) return $diff->i . ' menit lalu';
    return 'Baru saja';
}

/**
 * Generate booking code
 */
function generateBookingCode() {
    return 'FKM-' . date('Ymd') . '-' . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate phone
 */
function isValidPhone($phone) {
    return preg_match('/^[0-9+\-\s]{8,15}$/', $phone);
}

/**
 * Upload file gambar
 */
function uploadImage($file, $targetDir, $prefix = 'img') {
    // Check error
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Gagal mengupload file.'];
    }
    
    // Check size
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'message' => 'Ukuran file maksimal 2MB.'];
    }
    
    // Check MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        return ['success' => false, 'message' => 'Format file harus JPG, PNG, atau WebP.'];
    }
    
    // Check extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT)) {
        return ['success' => false, 'message' => 'Ekstensi file tidak diizinkan.'];
    }
    
    // Generate unique filename
    $filename = $prefix . '_' . uniqid() . '_' . time() . '.' . $ext;
    $targetPath = $targetDir . $filename;
    
    // Create directory if not exists
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    // Move file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => 'Gagal menyimpan file.'];
}

/**
 * Delete file
 */
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        unlink($filepath);
    }
}

/**
 * Badge status booking
 */
function bookingStatusBadge($status) {
    return match($status) {
        'pending'   => '<span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Pending</span>',
        'confirmed' => '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Confirmed</span>',
        'cancelled' => '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Cancelled</span>',
        'completed' => '<span class="badge bg-info"><i class="bi bi-trophy me-1"></i>Completed</span>',
        default     => '<span class="badge bg-secondary">' . ucfirst($status) . '</span>'
    };
}

/**
 * Badge status pembayaran
 */
function paymentStatusBadge($status) {
    return match($status) {
        'unpaid'               => '<span class="badge bg-danger"><i class="bi bi-wallet me-1"></i>Belum Bayar</span>',
        'waiting_confirmation' => '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu Konfirmasi</span>',
        'paid'                 => '<span class="badge bg-success"><i class="bi bi-check2-all me-1"></i>Lunas</span>',
        'rejected'             => '<span class="badge bg-danger"><i class="bi bi-x-lg me-1"></i>Ditolak</span>',
        'refunded'             => '<span class="badge bg-secondary"><i class="bi bi-arrow-return-left me-1"></i>Refund</span>',
        default                => '<span class="badge bg-secondary">' . ucfirst($status) . '</span>'
    };
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn();
}

/**
 * Create notification
 */
function createNotification($pdo, $userId, $title, $message) {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
    $stmt->execute([$userId, $title, $message]);
}

/**
 * CSRF token generation
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF token validation
 */
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Render CSRF hidden input
 */
function csrfField() {
    echo '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}
