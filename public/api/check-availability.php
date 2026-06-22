<?php
/**
 * FutsalKota Mataram - API: Check Availability
 * Endpoint AJAX untuk cek ketersediaan jadwal
 */
header('Content-Type: application/json');

session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/functions.php';

$courtId    = (int)($_GET['court_id'] ?? $_POST['court_id'] ?? 0);
$bookingDate = trim($_GET['booking_date'] ?? $_POST['booking_date'] ?? '');
$startTime  = trim($_GET['start_time'] ?? $_POST['start_time'] ?? '');
$duration   = (int)($_GET['duration'] ?? $_POST['duration'] ?? 1);

// Validasi input
if ($courtId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Court ID tidak valid.']);
    exit;
}
if (empty($bookingDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
    echo json_encode(['success' => false, 'message' => 'Tanggal tidak valid.']);
    exit;
}
if ($bookingDate < date('Y-m-d')) {
    echo json_encode(['success' => false, 'message' => 'Tanggal tidak boleh sebelum hari ini.']);
    exit;
}
if ($duration < 1) {
    echo json_encode(['success' => false, 'message' => 'Durasi minimal 1 jam.']);
    exit;
}

// Get court & venue info
$stmtCourt = $pdo->prepare("
    SELECT c.*, v.opening_time, v.closing_time, v.venue_name, v.status as venue_status
    FROM courts c 
    JOIN venues v ON v.id = c.venue_id 
    WHERE c.id = ? AND c.status = 'active' AND v.status = 'active'
");
$stmtCourt->execute([$courtId]);
$court = $stmtCourt->fetch();

if (!$court) {
    echo json_encode(['success' => false, 'message' => 'Lapangan tidak ditemukan atau tidak aktif.']);
    exit;
}

$openTime  = $court['opening_time'];
$closeTime = $court['closing_time'];

// Jika ada start_time spesifik, cek satu slot
if (!empty($startTime)) {
    $endTime = date('H:i:s', strtotime($startTime) + ($duration * 3600));
    
    // Validasi jam operasional
    if ($startTime < $openTime) {
        echo json_encode(['success' => false, 'message' => "Jam mulai harus setelah jam buka ({$openTime})."]);
        exit;
    }
    if ($endTime > $closeTime) {
        echo json_encode(['success' => false, 'message' => "Booking melewati jam tutup ({$closeTime})."]);
        exit;
    }
    
    // Cek bentrok booking
    $stmtConflict = $pdo->prepare("
        SELECT id, booking_code, start_time, end_time 
        FROM bookings 
        WHERE court_id = ? 
        AND booking_date = ? 
        AND booking_status IN ('pending', 'confirmed')
        AND ? < end_time 
        AND ? > start_time
    ");
    $stmtConflict->execute([$courtId, $bookingDate, $startTime, $endTime]);
    $conflicts = $stmtConflict->fetchAll();
    
    // Cek blocked schedule
    $stmtBlocked = $pdo->prepare("
        SELECT id, reason, start_time, end_time 
        FROM blocked_schedules 
        WHERE court_id = ? 
        AND block_date = ? 
        AND ? < end_time 
        AND ? > start_time
    ");
    $stmtBlocked->execute([$courtId, $bookingDate, $startTime, $endTime]);
    $blocked = $stmtBlocked->fetchAll();
    
    if (!empty($conflicts)) {
        echo json_encode([
            'success' => true,
            'available' => false,
            'reason' => 'Jadwal sudah dibooking.',
            'conflicts' => $conflicts
        ]);
    } elseif (!empty($blocked)) {
        echo json_encode([
            'success' => true,
            'available' => false,
            'reason' => 'Jadwal diblokir: ' . ($blocked[0]['reason'] ?? 'Maintenance'),
            'blocked' => $blocked
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'available' => true,
            'court' => [
                'id' => $court['id'],
                'name' => $court['court_name'],
                'price_per_hour' => $court['price_per_hour'],
                'venue_name' => $court['venue_name']
            ],
            'booking' => [
                'date' => $bookingDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration' => $duration,
                'total_price' => $duration * $court['price_per_hour']
            ]
        ]);
    }
    exit;
}

// Jika tidak ada start_time, return semua slot untuk tanggal tersebut
$slots = [];
$currentHour = strtotime($openTime);
$closeHour   = strtotime($closeTime);

while ($currentHour < $closeHour) {
    $slotStart = date('H:i:s', $currentHour);
    $slotEnd   = date('H:i:s', $currentHour + 3600);
    
    // Cek booking
    $stmtSlotConflict = $pdo->prepare("
        SELECT id FROM bookings 
        WHERE court_id = ? AND booking_date = ? 
        AND booking_status IN ('pending', 'confirmed')
        AND ? < end_time AND ? > start_time
        LIMIT 1
    ");
    $stmtSlotConflict->execute([$courtId, $bookingDate, $slotStart, $slotEnd]);
    
    // Cek blocked
    $stmtSlotBlocked = $pdo->prepare("
        SELECT id, reason FROM blocked_schedules 
        WHERE court_id = ? AND block_date = ? 
        AND ? < end_time AND ? > start_time
        LIMIT 1
    ");
    $stmtSlotBlocked->execute([$courtId, $bookingDate, $slotStart, $slotEnd]);
    
    $booked = $stmtSlotConflict->fetch();
    $blockedSlot = $stmtSlotBlocked->fetch();
    
    $status = 'available';
    $reason = '';
    if ($booked) {
        $status = 'booked';
        $reason = 'Sudah dibooking';
    } elseif ($blockedSlot) {
        $status = 'blocked';
        $reason = $blockedSlot['reason'] ?? 'Diblokir';
    }
    
    // Jika hari ini, cek apakah slot sudah lewat
    if ($bookingDate === date('Y-m-d') && $slotStart <= date('H:i:s')) {
        $status = 'blocked';
        $reason = 'Waktu sudah lewat';
    }
    
    $slots[] = [
        'start' => date('H:i', $currentHour),
        'end'   => date('H:i', $currentHour + 3600),
        'status' => $status,
        'reason' => $reason
    ];
    
    $currentHour += 3600;
}

echo json_encode([
    'success' => true,
    'court' => [
        'id' => $court['id'],
        'name' => $court['court_name'],
        'price_per_hour' => $court['price_per_hour'],
        'venue_name' => $court['venue_name']
    ],
    'opening_time' => $openTime,
    'closing_time' => $closeTime,
    'date' => $bookingDate,
    'slots' => $slots
]);
