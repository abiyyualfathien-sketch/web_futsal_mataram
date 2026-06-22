<?php
/**
 * FutsalKota Mataram - Proses Upload Pembayaran
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['user']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/user/my-bookings.php');
}

// Validate CSRF
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Token keamanan tidak valid.');
    redirect('/user/my-bookings.php');
}

$bookingId     = (int)($_POST['booking_id'] ?? 0);
$paymentMethod = trim($_POST['payment_method'] ?? '');
$amount        = (float)($_POST['amount'] ?? 0);

if ($bookingId <= 0 || empty($paymentMethod) || $amount <= 0) {
    setFlash('danger', 'Formulir pembayaran tidak lengkap.');
    redirect('/user/my-bookings.php');
}

// Check booking
$stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
$stmt->execute([$bookingId, currentUserId()]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlash('danger', 'Booking tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('/user/my-bookings.php');
}

// Check if eligible for payment
if (!in_array($booking['payment_status'], ['unpaid', 'rejected'])) {
    setFlash('warning', 'Booking ini sudah dibayar atau sedang dalam proses verifikasi.');
    redirect('/user/booking-detail.php?id=' . $bookingId);
}

// Handle file upload
if (!isset($_FILES['proof_image']) || $_FILES['proof_image']['error'] !== UPLOAD_ERR_OK) {
    setFlash('danger', 'Harap upload bukti transfer gambar.');
    redirect('/user/booking-detail.php?id=' . $bookingId);
}

$uploadResult = uploadImage($_FILES['proof_image'], UPLOAD_PAYMENT, 'pay');

if (!$uploadResult['success']) {
    setFlash('danger', $uploadResult['message']);
    redirect('/user/booking-detail.php?id=' . $bookingId);
}

$filename = $uploadResult['filename'];

try {
    $pdo->beginTransaction();
    
    // Insert into payments table
    $stmtPay = $pdo->prepare("
        INSERT INTO payments (booking_id, payment_method, amount, proof_image, payment_date, status)
        VALUES (?, ?, ?, ?, NOW(), 'pending')
    ");
    $stmtPay->execute([$bookingId, $paymentMethod, $amount, $filename]);
    
    // Update bookings payment_status
    $stmtBook = $pdo->prepare("
        UPDATE bookings 
        SET payment_status = 'waiting_confirmation' 
        WHERE id = ?
    ");
    $stmtBook->execute([$bookingId]);
    
    // Send notifications
    createNotification($pdo, currentUserId(), 'Pembayaran Sedang Diverifikasi', 
        "Pembayaran untuk booking {$booking['booking_code']} sedang diproses dan diverifikasi oleh tim kami.");
        
    // Notify owner
    $stmtOwner = $pdo->prepare("SELECT owner_id, venue_name FROM venues WHERE id = ?");
    $stmtOwner->execute([$booking['venue_id']]);
    $venue = $stmtOwner->fetch();
    if ($venue && $venue['owner_id']) {
        createNotification($pdo, $venue['owner_id'], 'Pembayaran Baru Menunggu Verifikasi', 
            "Ada pembayaran baru untuk booking {$booking['booking_code']} di venue {$venue['venue_name']}.");
    }
    
    // Notify admin
    $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
    foreach ($admins as $admin) {
        createNotification($pdo, $admin['id'], 'Pembayaran Baru', 
            "Ada pembayaran baru untuk booking {$booking['booking_code']} yang memerlukan konfirmasi.");
    }
    
    $pdo->commit();
    setFlash('success', 'Bukti pembayaran berhasil diupload. Harap tunggu verifikasi.');
    redirect('/user/booking-detail.php?id=' . $bookingId);
    
} catch (Exception $e) {
    $pdo->rollBack();
    // Delete uploaded file if DB fails
    deleteFile(UPLOAD_PAYMENT . $filename);
    error_log("Upload payment proof error: " . $e->getMessage());
    setFlash('danger', 'Gagal memproses pembayaran. Silakan coba lagi.');
    redirect('/user/booking-detail.php?id=' . $bookingId);
}
