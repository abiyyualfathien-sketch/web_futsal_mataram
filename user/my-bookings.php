<?php
/**
 * FutsalKota Mataram - Booking Saya
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['user']);

// Get filters
$statusFilter = trim($_GET['status'] ?? 'semua');
$search = trim($_GET['search'] ?? '');

// Build query
$query = "
    SELECT b.*, c.court_name, v.venue_name, v.image as venue_image
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    WHERE b.user_id = ?
";
$params = [currentUserId()];

// Apply status filter
if ($statusFilter === 'unpaid') {
    $query .= " AND b.payment_status = 'unpaid' AND b.booking_status = 'pending'";
} elseif ($statusFilter === 'waiting') {
    $query .= " AND b.payment_status = 'waiting_confirmation'";
} elseif ($statusFilter === 'paid') {
    $query .= " AND b.payment_status = 'paid' AND b.booking_status = 'confirmed'";
} elseif ($statusFilter === 'completed') {
    $query .= " AND b.booking_status = 'completed'";
} elseif ($statusFilter === 'cancelled') {
    $query .= " AND b.booking_status = 'cancelled'";
}

// Apply search filter
if (!empty($search)) {
    $query .= " AND (b.booking_code LIKE ? OR v.venue_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY b.booking_date DESC, b.start_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'Booking Saya';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <!-- Banner -->
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                <i class="bi bi-calendar-check me-2"></i>Booking Saya
            </h1>
            <p class="text-white-50 mb-0 mt-1">Kelola dan pantau semua riwayat sewa lapangan futsal Anda.</p>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Search and Tabs -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
            <div class="card-body p-3">
                <div class="row g-3 align-items-center">
                    <div class="col-md-7">
                        <!-- Navigation Tabs/Pills -->
                        <div class="d-flex flex-wrap gap-2">
                            <a href="?status=semua&search=<?= urlencode($search) ?>" class="btn btn-sm <?= $statusFilter == 'semua' ? 'btn-fkm' : 'btn-outline-secondary' ?>">
                                Semua
                            </a>
                            <a href="?status=unpaid&search=<?= urlencode($search) ?>" class="btn btn-sm <?= $statusFilter == 'unpaid' ? 'btn-fkm' : 'btn-outline-secondary' ?>">
                                Belum Bayar
                            </a>
                            <a href="?status=waiting&search=<?= urlencode($search) ?>" class="btn btn-sm <?= $statusFilter == 'waiting' ? 'btn-fkm' : 'btn-outline-secondary' ?>">
                                Menunggu Konfirmasi
                            </a>
                            <a href="?status=paid&search=<?= urlencode($search) ?>" class="btn btn-sm <?= $statusFilter == 'paid' ? 'btn-fkm' : 'btn-outline-secondary' ?>">
                                Lunas
                            </a>
                            <a href="?status=completed&search=<?= urlencode($search) ?>" class="btn btn-sm <?= $statusFilter == 'completed' ? 'btn-fkm' : 'btn-outline-secondary' ?>">
                                Selesai
                            </a>
                            <a href="?status=cancelled&search=<?= urlencode($search) ?>" class="btn btn-sm <?= $statusFilter == 'cancelled' ? 'btn-fkm' : 'btn-outline-secondary' ?>">
                                Dibatalkan
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-md-5">
                        <!-- Search form -->
                        <form method="GET" class="input-group">
                            <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Cari kode booking / nama venue..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-sm btn-fkm"><i class="bi bi-search"></i></button>
                            <?php if (!empty($search)): ?>
                                <a href="?status=<?= htmlspecialchars($statusFilter) ?>" class="btn btn-sm btn-outline-secondary d-flex align-items-center"><i class="bi bi-x"></i></a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Bookings List -->
        <?php if (empty($bookings)): ?>
            <div class="card border-0 shadow-sm py-5 text-center" style="border-radius:var(--radius-lg);">
                <div class="card-body">
                    <div class="text-muted mb-3" style="font-size:3rem;"><i class="bi bi-calendar-x"></i></div>
                    <h5 class="fw-bold">Tidak Ada Booking Ditemukan</h5>
                    <p class="text-secondary small">Anda belum melakukan booking atau tidak ada booking yang sesuai dengan filter saat ini.</p>
                    <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-fkm btn-sm mt-2">
                        <i class="bi bi-plus-lg me-1"></i>Mulai Booking
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($bookings as $booking): ?>
                    <div class="col-md-6 col-lg-12">
                        <div class="card border-0 shadow-sm venue-card-horizontal p-3" style="border-radius:var(--radius-lg);transition:all 0.2s;">
                            <div class="row g-3 align-items-center">
                                <div class="col-auto d-none d-lg-block">
                                    <?php if ($booking['venue_image']): ?>
                                        <img src="<?= BASE_URL ?>/uploads/venues/<?= htmlspecialchars($booking['venue_image']) ?>" 
                                             alt="<?= htmlspecialchars($booking['venue_name']) ?>" 
                                             class="rounded" style="width:120px;height:120px;object-fit:cover;">
                                    <?php else: ?>
                                        <div class="rounded bg-light text-muted d-flex align-items-center justify-content-center" style="width:120px;height:120px;">
                                            <i class="bi bi-building fs-1"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <span class="text-muted small fw-semibold">Kode: <?= htmlspecialchars($booking['booking_code']) ?></span>
                                            <h5 class="mb-0 fw-bold mt-1 text-dark" style="font-size:1.1rem;"><?= htmlspecialchars($booking['venue_name']) ?></h5>
                                            <div class="text-secondary small mt-1">
                                                <i class="bi bi-door-open me-1"></i><?= htmlspecialchars($booking['court_name']) ?>
                                            </div>
                                        </div>
                                        <div class="d-flex flex-column align-items-end gap-1">
                                            <?= bookingStatusBadge($booking['booking_status']) ?>
                                            <?= paymentStatusBadge($booking['payment_status']) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="row g-2 pt-2 border-top small text-secondary">
                                        <div class="col-6 col-md-3">
                                            <i class="bi bi-calendar3 me-1"></i><?= formatDate($booking['booking_date']) ?>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <i class="bi bi-clock me-1"></i><?= formatTime($booking['start_time']) ?> - <?= formatTime($booking['end_time']) ?>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <i class="bi bi-hourglass me-1"></i><?= $booking['duration'] ?> Jam
                                        </div>
                                        <div class="col-6 col-md-3 fw-bold text-dark text-md-end">
                                            Total: <span style="color:var(--primary);"><?= formatRupiah($booking['total_price']) ?></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-12 col-lg-auto border-top border-top-lg-0 pt-3 pt-lg-0 text-end">
                                    <div class="d-grid d-lg-block gap-2">
                                        <?php if ($booking['payment_status'] === 'unpaid' && $booking['booking_status'] === 'pending'): ?>
                                            <a href="<?= BASE_URL ?>/user/booking-detail.php?id=<?= $booking['id'] ?>" class="btn btn-warning btn-sm fw-semibold text-dark">
                                                <i class="bi bi-wallet2 me-1"></i>Bayar Sekarang
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/user/booking-detail.php?id=<?= $booking['id'] ?>" class="btn btn-outline-secondary btn-sm">
                                                <i class="bi bi-eye me-1"></i>Lihat Detail
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
