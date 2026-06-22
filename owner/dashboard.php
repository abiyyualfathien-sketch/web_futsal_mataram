<?php
/**
 * FutsalKota Mataram - Owner Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['owner']);

$ownerId = currentUserId();

// 1. Stats
// Total Venues
$stmtV = $pdo->prepare("SELECT COUNT(*) FROM venues WHERE owner_id = ?");
$stmtV->execute([$ownerId]);
$totalVenues = $stmtV->fetchColumn();

// Total Courts
$stmtC = $pdo->prepare("SELECT COUNT(*) FROM courts c JOIN venues v ON v.id = c.venue_id WHERE v.owner_id = ?");
$stmtC->execute([$ownerId]);
$totalCourts = $stmtC->fetchColumn();

// Total Bookings (Confirmed/Completed)
$stmtB = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN venues v ON v.id = b.venue_id WHERE v.owner_id = ?");
$stmtB->execute([$ownerId]);
$totalBookings = $stmtB->fetchColumn();

// Total Revenue (Confirmed / Completed & Paid)
$stmtRev = $pdo->prepare("
    SELECT SUM(b.total_price) FROM bookings b 
    JOIN venues v ON v.id = b.venue_id 
    WHERE v.owner_id = ? AND b.payment_status = 'paid' AND b.booking_status IN ('confirmed', 'completed')
");
$stmtRev->execute([$ownerId]);
$totalRevenue = (float)$stmtRev->fetchColumn();

// 2. Recent Bookings (Last 5)
$stmtRecent = $pdo->prepare("
    SELECT b.*, c.court_name, v.venue_name, u.name as customer_name
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    JOIN users u ON u.id = b.user_id
    WHERE v.owner_id = ?
    ORDER BY b.created_at DESC
    LIMIT 5
");
$stmtRecent->execute([$ownerId]);
$recentBookings = $stmtRecent->fetchAll();

// 3. Recent Notifications (Last 5)
$stmtNotif = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmtNotif->execute([$ownerId]);
$notifications = $stmtNotif->fetchAll();

$pageTitle = 'Dashboard Owner';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <!-- Welcome Header -->
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                        Dashboard Pemilik Venue
                    </h1>
                    <p class="text-white-50 mb-0 mt-1">Kelola lapangan, pantau booking masuk, dan verifikasi pembayaran pelanggan Anda.</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-inline-flex p-3 rounded-circle mb-3 bg-light-primary text-primary" style="font-size:1.5rem;">
                            <i class="bi bi-building"></i>
                        </div>
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Venue Saya</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1"><?= $totalVenues ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-inline-flex p-3 rounded-circle mb-3 bg-light-success text-success" style="font-size:1.5rem;">
                            <i class="bi bi-door-open"></i>
                        </div>
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Total Lapangan</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1"><?= $totalCourts ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-inline-flex p-3 rounded-circle mb-3 bg-light-warning text-warning" style="font-size:1.5rem;">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Total Booking</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1"><?= $totalBookings ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-inline-flex p-3 rounded-circle mb-3 bg-light-danger text-danger" style="font-size:1.5rem;">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Pendapatan Lunas</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1" style="color:var(--primary) !important;"><?= formatRupiah($totalRevenue) ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Left Column: Actions & Recent Bookings -->
            <div class="col-lg-8">
                <!-- Quick Management Links -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-grid-3x3-gap text-primary me-2"></i>Menu Cepat
                        </h5>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <a href="<?= BASE_URL ?>/owner/my-venues.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2">
                                    <i class="bi bi-building fs-3"></i> Kelola Venue
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="<?= BASE_URL ?>/owner/bookings.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2">
                                    <i class="bi bi-calendar-range fs-3"></i> Booking Masuk
                                </a>
                            </div>
                            <div class="col-md-4">
                                <a href="<?= BASE_URL ?>/owner/blocked-schedules.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2">
                                    <i class="bi bi-calendar-x fs-3"></i> Liburkan / Blokir Jadwal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Bookings Table -->
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-card-list text-primary me-2"></i>Booking Masuk Terakhir
                            </h5>
                            <a href="<?= BASE_URL ?>/owner/bookings.php" class="small text-primary fw-semibold text-decoration-none">
                                Lihat Semua
                            </a>
                        </div>
                        
                        <?php if (empty($recentBookings)): ?>
                            <div class="text-center py-4 text-muted">
                                Belum ada booking masuk.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Kode</th>
                                            <th>Penyewa</th>
                                            <th>Venue & Lapangan</th>
                                            <th>Jadwal Main</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentBookings as $rb): ?>
                                            <tr>
                                                <td class="fw-semibold text-dark small"><?= htmlspecialchars($rb['booking_code']) ?></td>
                                                <td class="small fw-semibold"><?= htmlspecialchars($rb['customer_name']) ?></td>
                                                <td>
                                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($rb['venue_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.75rem;"><?= htmlspecialchars($rb['court_name']) ?></div>
                                                </td>
                                                <td class="small">
                                                    <div><?= date('d M Y', strtotime($rb['booking_date'])) ?></div>
                                                    <div class="text-muted" style="font-size:0.75rem;"><?= formatTime($rb['start_time']) ?> - <?= formatTime($rb['end_time']) ?></div>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1 align-items-start">
                                                        <?= bookingStatusBadge($rb['booking_status']) ?>
                                                        <?= paymentStatusBadge($rb['payment_status']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="<?= BASE_URL ?>/owner/bookings.php?search=<?= urlencode($rb['booking_code']) ?>" class="btn btn-fkm btn-xs py-1 px-2" style="font-size:0.75rem;">
                                                        Kelola
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Notifications -->
            <div class="col-lg-4">
                <!-- Notifications Card -->
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-bell text-primary me-2"></i>Notifikasi Terkini
                            </h5>
                            <a href="<?= BASE_URL ?>/owner/notifications.php" class="small text-primary fw-semibold text-decoration-none">
                                Lihat Semua
                            </a>
                        </div>
                        
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-4 text-muted small">
                                Tidak ada notifikasi baru.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($notifications as $notif): ?>
                                    <div class="d-flex gap-3 align-items-start pb-2 border-bottom">
                                        <div class="mt-1" style="font-size:1.2rem; color:<?= $notif['is_read'] ? 'var(--gray-400)' : 'var(--primary)' ?>;">
                                            <i class="bi bi-dot" style="font-size:2rem;line-height:0;vertical-align:middle;display:<?= $notif['is_read'] ? 'none' : 'inline' ?>;"></i>
                                            <i class="bi <?= $notif['is_read'] ? 'bi-envelope-open' : 'bi-envelope' ?>"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-semibold text-dark small" style="font-size:0.85rem;"><?= htmlspecialchars($notif['title']) ?></h6>
                                            <p class="text-secondary mb-1 small" style="font-size:0.75rem;"><?= htmlspecialchars($notif['message']) ?></p>
                                            <small class="text-muted block" style="font-size:0.65rem;"><?= timeAgo($notif['created_at']) ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
