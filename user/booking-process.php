<?php
/**
 * FutsalKota Mataram - Proses Booking (POST handler)
 * Menggunakan database transaction untuk mencegah double booking
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['user']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/user/check-availability.php');
}

// Validate CSRF
if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
    redirect('/user/check-availability.php');
}

$venueId    = (int)($_POST['venue_id'] ?? 0);
$courtId    = (int)($_POST['court_id'] ?? 0);
$bookingDate = trim($_POST['booking_date'] ?? '');
$startTime  = trim($_POST['start_time'] ?? '');
$endTime    = trim($_POST['end_time'] ?? '');
$duration   = (int)($_POST['duration'] ?? 0);
$totalPrice = (float)($_POST['total_price'] ?? 0);
$notes      = trim($_POST['notes'] ?? '');

// Validasi
if (!$venueId || !$courtId || !$bookingDate || !$startTime || !$endTime || $duration < 1) {
    setFlash('danger', 'Data booking tidak lengkap.');
    redirect('/user/check-availability.php');
}

if ($bookingDate < date('Y-m-d')) {
    setFlash('danger', 'Tanggal booking tidak boleh sebelum hari ini.');
    redirect('/user/check-availability.php');
}

// Get court & venue info untuk validasi ulang
$stmtCourt = $pdo->prepare("
    SELECT c.*, v.opening_time, v.closing_time 
    FROM courts c JOIN venues v ON v.id = c.venue_id 
    WHERE c.id = ? AND c.venue_id = ? AND c.status = 'active' AND v.status = 'active'
");
$stmtCourt->execute([$courtId, $venueId]);
$court = $stmtCourt->fetch();

if (!$court) {
    setFlash('danger', 'Lapangan tidak ditemukan atau tidak aktif.');
    redirect('/user/check-availability.php');
}

// Validasi jam operasional
if ($startTime < $court['opening_time'] || $endTime > $court['closing_time']) {
    setFlash('danger', 'Jam booking di luar jam operasional venue.');
    redirect('/user/check-availability.php');
}

// Hitung ulang harga
$calculatedPrice = $duration * $court['price_per_hour'];

// === TRANSACTION: Cek ulang & insert booking ===
try {
    $pdo->beginTransaction();
    
    // Lock & cek bentrok booking (SELECT FOR UPDATE)
    $stmtConflict = $pdo->prepare("
        SELECT id FROM bookings 
        WHERE court_id = ? 
        AND booking_date = ? 
        AND booking_status IN ('pending', 'confirmed')
        AND ? < end_time 
        AND ? > start_time
        FOR UPDATE
    ");
    $stmtConflict->execute([$courtId, $bookingDate, $startTime, $endTime]);
    
    if ($stmtConflict->fetch()) {
        $pdo->rollBack();
        setFlash('danger', 'Maaf, jadwal sudah dibooking oleh pengguna lain. Silakan pilih jadwal lain.');
        redirect('/user/check-availability.php?venue_id=' . $venueId . '&court_id=' . $courtId);
    }
    
    // Cek blocked schedules
    $stmtBlocked = $pdo->prepare("
        SELECT id FROM blocked_schedules 
        WHERE court_id = ? AND block_date = ? 
        AND ? < end_time AND ? > start_time
    ");
    $stmtBlocked->execute([$courtId, $bookingDate, $startTime, $endTime]);
    
    if ($stmtBlocked->fetch()) {
        $pdo->rollBack();
        setFlash('danger', 'Jadwal ini sedang diblokir. Silakan pilih jadwal lain.');
        redirect('/user/check-availability.php?venue_id=' . $venueId . '&court_id=' . $courtId);
    }
    
    // Generate booking code
    $bookingCode = generateBookingCode();
    
    // Pastikan kode unik
    $stmtCode = $pdo->prepare("SELECT id FROM bookings WHERE booking_code = ?");
    $stmtCode->execute([$bookingCode]);
    while ($stmtCode->fetch()) {
        $bookingCode = generateBookingCode();
        $stmtCode->execute([$bookingCode]);
    }
    
    // Insert booking
    $stmtInsert = $pdo->prepare("
        INSERT INTO bookings (booking_code, user_id, venue_id, court_id, booking_date, start_time, end_time, duration, total_price, payment_status, booking_status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', 'pending', ?)
    ");
    $stmtInsert->execute([
        $bookingCode,
        currentUserId(),
        $venueId,
        $courtId,
        $bookingDate,
        $startTime,
        $endTime,
        $duration,
        $calculatedPrice,
        $notes
    ]);
    
    $bookingId = $pdo->lastInsertId();
    
    // Kirim notifikasi ke user
    createNotification($pdo, currentUserId(), 'Booking Berhasil', 
        "Booking Anda dengan kode $bookingCode berhasil dibuat. Silakan lakukan pembayaran.");
    
    // Kirim notifikasi ke owner
    $stmtOwner = $pdo->prepare("SELECT owner_id FROM venues WHERE id = ?");
    $stmtOwner->execute([$venueId]);
    $ownerId = $stmtOwner->fetchColumn();
    if ($ownerId) {
        $stmtVName = $pdo->prepare("SELECT venue_name FROM venues WHERE id = ?");
        $stmtVName->execute([$venueId]);
        $vName = $stmtVName->fetchColumn();
        createNotification($pdo, $ownerId, 'Booking Baru', 
            "Ada booking baru di venue $vName untuk tanggal " . formatDate($bookingDate) . ".");
    }
    
    // Kirim notifikasi ke admin
    $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND status = 'active'")->fetchAll();
    foreach ($admins as $admin) {
        createNotification($pdo, $admin['id'], 'Booking Baru', 
            "Booking baru dengan kode $bookingCode telah dibuat.");
    }
    
    $pdo->commit();
    
    setFlash('success', 'Booking berhasil dibuat! Kode booking: ' . $bookingCode);
    redirect('/user/booking-detail.php?id=' . $bookingId);
    
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Booking error: " . $e->getMessage());
    setFlash('danger', 'Terjadi kesalahan saat membuat booking. Silakan coba lagi.');
    redirect('/user/check-availability.php?venue_id=' . $venueId . '&court_id=' . $courtId);
}
