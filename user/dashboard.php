<?php
/**
 * FutsalKota Mataram - User Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['user']);

$userId = currentUserId();

// Statistics
$totalBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
$totalBookings->execute([$userId]);
$totalCount = $totalBookings->fetchColumn();

$pendingPayments = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND payment_status = 'unpaid' AND booking_status = 'pending'");
$pendingPayments->execute([$userId]);
$pendingCount = $pendingPayments->fetchColumn();

$confirmedBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND booking_status = 'confirmed'");
$confirmedBookings->execute([$userId]);
$confirmedCount = $confirmedBookings->fetchColumn();

// Get next upcoming booking (today or in future, confirmed)
$stmtUpcoming = $pdo->prepare("
    SELECT b.*, c.court_name, v.venue_name, v.address, v.phone as venue_phone
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    WHERE b.user_id = ? 
      AND b.booking_status = 'confirmed' 
      AND (b.booking_date > CURRENT_DATE OR (b.booking_date = CURRENT_DATE AND b.start_time >= CURRENT_TIME))
    ORDER BY b.booking_date ASC, b.start_time ASC
    LIMIT 1
");
$stmtUpcoming->execute([$userId]);
$upcoming = $stmtUpcoming->fetch();

// Get recent bookings (last 5)
$stmtRecent = $pdo->prepare("
    SELECT b.*, c.court_name, v.venue_name
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
    LIMIT 5
");
$stmtRecent->execute([$userId]);
$recentBookings = $stmtRecent->fetchAll();

// Get recent notifications (last 5)
$stmtNotif = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmtNotif->execute([$userId]);
$notifications = $stmtNotif->fetchAll();

$pageTitle = 'Dashboard';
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
                        Halo, <?= htmlspecialchars($_SESSION['user_name']) ?>!
                    </h1>
                    <p class="text-white-50 mb-0 mt-1">Selamat datang kembali di FutsalKota Mataram. Siap main hari ini?</p>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-hero-primary btn-sm">
                        <i class="bi bi-search me-1"></i>Cari Lapangan Baru
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);transition:transform 0.2s;">
                    <div class="card-body p-4">
                        <div class="d-inline-flex p-3 rounded-circle mb-3 bg-light-primary text-primary" style="font-size:1.5rem;">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Total Booking</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1"><?= $totalCount ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);transition:transform 0.2s;">
                    <div class="card-body p-4">
                        <div class="d-inline-flex p-3 rounded-circle mb-3 bg-light-warning text-warning" style="font-size:1.5rem;">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Menunggu Pembayaran</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1"><?= $pendingCount ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);transition:transform 0.2s;">
                    <div class="card-body p-4">
                        <div class="d-inline-flex p-3 rounded-circle mb-3 bg-light-success text-success" style="font-size:1.5rem;">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Jadwal Aktif / Lunas</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1"><?= $confirmedCount ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Left Column: Upcoming & Recent Bookings -->
            <div class="col-lg-8">
                <!-- Upcoming Booking -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-calendar-event text-primary me-2"></i>Jadwal Main Terdekat
                        </h5>
                        
                        <?php if ($upcoming): ?>
                            <div class="p-4 rounded-3 text-white" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));">
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-8">
                                        <span class="badge bg-white text-primary mb-2 fw-semibold">CONFIRMED</span>
                                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($upcoming['venue_name']) ?></h4>
                                        <p class="small text-white-50 mb-3"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($upcoming['address']) ?></p>
                                        
                                        <div class="row g-2 text-white small">
                                            <div class="col-6">
                                                <i class="bi bi-door-open me-1"></i><?= htmlspecialchars($upcoming['court_name']) ?>
                                            </div>
                                            <div class="col-6">
                                                <i class="bi bi-calendar3 me-1"></i><?= formatDate($upcoming['booking_date']) ?>
                                            </div>
                                            <div class="col-6">
                                                <i class="bi bi-clock me-1"></i><?= formatTime($upcoming['start_time']) ?> - <?= formatTime($upcoming['end_time']) ?>
                                            </div>
                                            <div class="col-6">
                                                <i class="bi bi-hourglass me-1"></i><?= $upcoming['duration'] ?> Jam
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4 text-md-end">
                                        <a href="<?= BASE_URL ?>/user/booking-detail.php?id=<?= $upcoming['id'] ?>" class="btn btn-light text-primary fw-bold px-4 py-2 mt-3 mt-md-0 shadow-sm" style="border-radius:var(--radius-md);">
                                            Detail Booking
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="border rounded p-4 text-center text-muted">
                                <i class="bi bi-emoji-smile fs-1 mb-2 d-block"></i>
                                Tidak ada jadwal main terdekat. Yuk sewa lapangan!
                                <div class="mt-3">
                                    <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-fkm btn-sm">
                                        Cari Lapangan
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Bookings Table -->
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-clock-history text-primary me-2"></i>Aktivitas Booking Terakhir
                            </h5>
                            <a href="<?= BASE_URL ?>/user/my-bookings.php" class="small text-primary fw-semibold text-decoration-none">
                                Lihat Semua
                            </a>
                        </div>
                        
                        <?php if (empty($recentBookings)): ?>
                            <div class="text-center py-4 text-muted">
                                Belum ada riwayat sewa.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Kode</th>
                                            <th>Venue</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentBookings as $rb): ?>
                                            <tr>
                                                <td class="fw-semibold text-dark small"><?= htmlspecialchars($rb['booking_code']) ?></td>
                                                <td>
                                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($rb['venue_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.75rem;"><?= htmlspecialchars($rb['court_name']) ?></div>
                                                </td>
                                                <td class="text-muted small"><?= formatDate($rb['booking_date']) ?></td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1 align-items-start">
                                                        <?= bookingStatusBadge($rb['booking_status']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="<?= BASE_URL ?>/user/booking-detail.php?id=<?= $rb['id'] ?>" class="btn btn-outline-secondary btn-xs py-1 px-2" style="font-size:0.75rem;">
                                                        <i class="bi bi-eye"></i> Detail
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
            
            <!-- Right Column: Notifications & Quick Contacts -->
            <div class="col-lg-4">
                <!-- Notifications Card -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-bell text-primary me-2"></i>Notifikasi Terbaru
                            </h5>
                            <a href="<?= BASE_URL ?>/user/notifications.php" class="small text-primary fw-semibold text-decoration-none">
                                Lihat Semua
                            </a>
                        </div>
                        
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-4 text-muted small">
                                Tidak ada notifikasi terbaru.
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
                
                <!-- Quick Info Help Card -->
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); background: linear-gradient(135deg, var(--white), var(--gray-100)); border-left: 4px solid var(--accent);">
                    <div class="card-body p-4">
                        <h6 class="fw-bold text-dark"><i class="bi bi-question-circle me-2"></i>Butuh Bantuan?</h6>
                        <p class="text-secondary small">Jika Anda mengalami kendala saat memesan lapangan, mengunggah pembayaran, atau butuh bantuan lainnya, tim Customer Service FutsalKota siap melayani Anda.</p>
                        <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-sm btn-fkm d-inline-flex align-items-center mt-2 fw-semibold">
                            <i class="bi bi-whatsapp me-2"></i>Hubungi WhatsApp CS
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
