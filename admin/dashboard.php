<?php
/**
 * FutsalKota Mataram - Admin Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['admin']);

// Stats
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalOwners = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn();
$totalVenues = $pdo->query("SELECT COUNT(*) FROM venues")->fetchColumn();
$totalCourts = $pdo->query("SELECT COUNT(*) FROM courts")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalRevenue = (float)$pdo->query("
    SELECT SUM(total_price) FROM bookings 
    WHERE payment_status = 'paid' AND booking_status IN ('confirmed', 'completed')
")->fetchColumn();

// Recent bookings (last 5)
$recentBookings = $pdo->query("
    SELECT b.*, c.court_name, v.venue_name, u.name as customer_name
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    JOIN users u ON u.id = b.user_id
    ORDER BY b.created_at DESC
    LIMIT 5
")->fetchAll();

// Recent Users (last 5)
$recentUsers = $pdo->query("
    SELECT * FROM users 
    WHERE role != 'admin'
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll();

// Recent Notifications (last 5)
$notifications = $pdo->query("
    SELECT * FROM notifications 
    WHERE user_id = " . currentUserId() . "
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard Admin';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <!-- Banner -->
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                Dashboard Administrator
            </h1>
            <p class="text-white-50 mb-0 mt-1">Platform management, pemantauan omset sistem, dan kendali pengguna FutsalKota Mataram.</p>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Stats Row -->
        <div class="row g-3 mb-4">
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-3">
                        <div class="text-primary mb-2" style="font-size:1.5rem;"><i class="bi bi-people"></i></div>
                        <h6 class="text-muted small fw-semibold uppercase">Penyewa</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalUsers ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-3">
                        <div class="text-warning mb-2" style="font-size:1.5rem;"><i class="bi bi-person-badge"></i></div>
                        <h6 class="text-muted small fw-semibold uppercase">Owner</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalOwners ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-3">
                        <div class="text-success mb-2" style="font-size:1.5rem;"><i class="bi bi-building"></i></div>
                        <h6 class="text-muted small fw-semibold uppercase">Venue</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalVenues ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-2 col-6">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-3">
                        <div class="text-info mb-2" style="font-size:1.5rem;"><i class="bi bi-door-open"></i></div>
                        <h6 class="text-muted small fw-semibold uppercase">Lapangan</h6>
                        <h3 class="fw-bold mb-0 text-dark"><?= $totalCourts ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 col-12">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg); background: linear-gradient(135deg, #e6f4ea, #ffffff); border-left: 5px solid var(--primary);">
                    <div class="card-body p-3">
                        <div class="text-success mb-1" style="font-size:1.3rem;"><i class="bi bi-cash-stack"></i></div>
                        <h6 class="text-muted small fw-semibold uppercase mb-1">Total Omset Platform</h6>
                        <h4 class="fw-bold mb-0" style="color:var(--primary);"><?= formatRupiah($totalRevenue) ?></h4>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Navigation Menu Grid -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
            <div class="card-body p-4">
                <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                    <i class="bi bi-menu-app text-primary me-2"></i>Menu Panel Admin
                </h5>
                <div class="row g-2">
                    <div class="col-md-3">
                        <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2">
                            <i class="bi bi-people fs-3"></i> Kelola User & Owner
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?= BASE_URL ?>/admin/venues.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2">
                            <i class="bi bi-building fs-3"></i> Kelola Venue
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?= BASE_URL ?>/admin/bookings.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2">
                            <i class="bi bi-calendar-range fs-3"></i> Semua Booking
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-secondary w-100 py-3 d-flex flex-column align-items-center gap-2">
                            <i class="bi bi-file-earmark-bar-graph fs-3"></i> Laporan Keuangan
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Left: Recent Bookings -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-receipt text-primary me-2"></i>Booking Masuk Terakhir
                            </h5>
                            <a href="<?= BASE_URL ?>/admin/bookings.php" class="small text-primary fw-semibold text-decoration-none">
                                Lihat Semua
                            </a>
                        </div>
                        
                        <?php if (empty($recentBookings)): ?>
                            <div class="text-center py-4 text-muted">
                                Belum ada booking masuk di platform.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Kode</th>
                                            <th>Penyewa</th>
                                            <th>Venue & Lapangan</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentBookings as $rb): ?>
                                            <tr>
                                                <td class="fw-semibold text-dark small"><?= htmlspecialchars($rb['booking_code']) ?></td>
                                                <td class="small fw-semibold"><?= htmlspecialchars($rb['customer_name']) ?></td>
                                                <td>
                                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($rb['venue_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.7rem;"><?= htmlspecialchars($rb['court_name']) ?></div>
                                                </td>
                                                <td class="small text-muted"><?= formatDate($rb['booking_date']) ?></td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1 align-items-start">
                                                        <?= bookingStatusBadge($rb['booking_status']) ?>
                                                        <?= paymentStatusBadge($rb['payment_status']) ?>
                                                    </div>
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
            
            <!-- Right: Recent Users & Notifications -->
            <div class="col-lg-4">
                <!-- Recent Users -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-person-plus text-primary me-2"></i>Registrasi Baru
                        </h5>
                        
                        <?php if (empty($recentUsers)): ?>
                            <div class="text-center py-3 text-muted small">
                                Belum ada user terdaftar baru.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($recentUsers as $ru): ?>
                                    <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                                        <div>
                                            <h6 class="mb-0 fw-semibold text-dark small"><?= htmlspecialchars($ru['name']) ?></h6>
                                            <small class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($ru['email']) ?></small>
                                        </div>
                                        <span class="badge bg-light text-dark border"><?= ucfirst($ru['role']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Admin Notifications -->
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-bell text-primary me-2"></i>Notifikasi
                            </h5>
                            <a href="<?= BASE_URL ?>/admin/notifications.php" class="small text-primary fw-semibold text-decoration-none">
                                Lihat Semua
                            </a>
                        </div>
                        
                        <?php if (empty($notifications)): ?>
                            <div class="text-center py-3 text-muted small">
                                Tidak ada notifikasi baru.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($notifications as $notif): ?>
                                    <div class="pb-2 border-bottom">
                                        <div class="fw-semibold text-dark small"><?= htmlspecialchars($notif['title']) ?></div>
                                        <p class="text-secondary mb-1 small" style="font-size:0.75rem;"><?= htmlspecialchars($notif['message']) ?></p>
                                        <small class="text-muted" style="font-size:0.65rem;"><?= timeAgo($notif['created_at']) ?></small>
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
