<?php
/**
 * FutsalKota Mataram - Laporan Pendapatan Owner
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['owner']);

$ownerId = currentUserId();

// Filter dates
$startDate = trim($_GET['start_date'] ?? date('Y-m-01'));
$endDate   = trim($_GET['end_date'] ?? date('Y-m-d'));
$venueId   = (int)($_GET['venue_id'] ?? 0);

// Get owner venues for filter dropdown
$stmtVenues = $pdo->prepare("SELECT id, venue_name FROM venues WHERE owner_id = ? AND status = 'active'");
$stmtVenues->execute([$ownerId]);
$venues = $stmtVenues->fetchAll();

// Build query for summary and records
$queryParts = "
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    JOIN users u ON u.id = b.user_id
    WHERE v.owner_id = ?
      AND b.booking_date BETWEEN ? AND ?
";
$params = [$ownerId, $startDate, $endDate];

if ($venueId > 0) {
    $queryParts .= " AND b.venue_id = ?";
    $params[] = $venueId;
}

// 1. Fetch total statistics
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(b.id) as total_bookings,
        SUM(CASE WHEN b.payment_status = 'paid' AND b.booking_status IN ('confirmed', 'completed') THEN 1 ELSE 0 END) as paid_bookings,
        SUM(CASE WHEN b.payment_status = 'paid' AND b.booking_status IN ('confirmed', 'completed') THEN b.total_price ELSE 0.00 END) as total_revenue,
        SUM(CASE WHEN b.booking_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_bookings
    $queryParts
");
$stmtStats->execute($params);
$stats = $stmtStats->fetch();

// 2. Fetch court-wise performance summary
$stmtCourts = $pdo->prepare("
    SELECT 
        c.court_name, 
        v.venue_name,
        COUNT(b.id) as booking_count,
        SUM(CASE WHEN b.payment_status = 'paid' AND b.booking_status IN ('confirmed', 'completed') THEN b.duration ELSE 0 END) as total_hours,
        SUM(CASE WHEN b.payment_status = 'paid' AND b.booking_status IN ('confirmed', 'completed') THEN b.total_price ELSE 0.00 END) as revenue
    $queryParts
    GROUP BY c.id
    ORDER BY revenue DESC
");
$stmtCourts->execute($params);
$courtStats = $stmtCourts->fetchAll();

// 3. Fetch detailed booking records
$stmtDetails = $pdo->prepare("
    SELECT b.*, c.court_name, v.venue_name, u.name as customer_name
    $queryParts
    ORDER BY b.booking_date ASC, b.start_time ASC
");
$stmtDetails->execute($params);
$detailedBookings = $stmtDetails->fetchAll();

$pageTitle = 'Laporan Pendapatan (Owner)';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                <i class="bi bi-file-earmark-bar-graph me-2"></i>Laporan Pendapatan Venue
            </h1>
            <p class="text-white-50 mb-0 mt-1">Pantau performa keuangan, total jam terpakai, dan ringkasan transaksi sewa lapangan Anda.</p>
        </div>
    </div>
    
    <div class="container py-4">
        <!-- Filter Card -->
        <div class="card border-0 shadow-sm mb-4 no-print" style="border-radius:var(--radius-lg);">
            <div class="card-body p-3">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Pilih Venue</label>
                        <select name="venue_id" class="form-select form-select-sm">
                            <option value="0">-- Semua Venue --</option>
                            <?php foreach ($venues as $venue): ?>
                                <option value="<?= $venue['id'] ?>" <?= $venueId == $venue['id'] ? 'selected' : '' ?>><?= htmlspecialchars($venue['venue_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Tanggal Mulai</label>
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= htmlspecialchars($startDate) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Tanggal Selesai</label>
                        <input type="date" name="end_date" class="form-control form-control-sm" value="<?= htmlspecialchars($endDate) ?>">
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-fkm flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                        <button type="button" onclick="window.print()" class="btn btn-sm btn-outline-secondary flex-fill"><i class="bi bi-printer me-1"></i>Cetak</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg); background: linear-gradient(135deg, #e6f4ea, #ffffff); border-left: 5px solid var(--primary);">
                    <div class="card-body p-4">
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Total Pendapatan (Lunas)</h6>
                        <h2 class="fw-bold mb-0 mt-1" style="color:var(--primary);"><?= formatRupiah($stats['total_revenue']) ?></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg); border-left: 5px solid var(--accent);">
                    <div class="card-body p-4">
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Booking Selesai / Lunas</h6>
                        <h2 class="fw-bold text-dark mb-0 mt-1"><?= $stats['paid_bookings'] ?> <span class="text-muted small font-normal" style="font-size:0.8rem;">dari <?= $stats['total_bookings'] ?> order</span></h2>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card border-0 shadow-sm text-center" style="border-radius:var(--radius-lg); border-left: 5px solid var(--danger);">
                    <div class="card-body p-4">
                        <h6 class="text-muted small fw-semibold uppercase tracking-wider">Booking Dibatalkan</h6>
                        <h2 class="fw-bold text-danger mb-0 mt-1"><?= $stats['cancelled_bookings'] ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Court Stats & Detailed list -->
        <div class="row g-4">
            <!-- Court Summary -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-grid-3x3 text-primary me-2"></i>Performa Lapangan
                        </h5>
                        
                        <?php if (empty($courtStats)): ?>
                            <div class="text-center py-5 text-muted">
                                Tidak ada data statistik lapangan.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Nama Lapangan</th>
                                            <th>Total Order</th>
                                            <th>Jam Terpakai</th>
                                            <th class="text-end">Omset</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($courtStats as $cs): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($cs['court_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.75rem;"><?= htmlspecialchars($cs['venue_name']) ?></div>
                                                </td>
                                                <td><?= $cs['booking_count'] ?> kali</td>
                                                <td><?= $cs['total_hours'] ?> jam</td>
                                                <td class="text-end fw-bold text-success"><?= formatRupiah($cs['revenue']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Revenue Share / Period info -->
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-info-circle text-primary me-2"></i>Informasi Periode Laporan
                        </h5>
                        <div class="p-3 bg-light rounded text-secondary small mb-4">
                            <div class="row g-2">
                                <div class="col-5">Rentang Tanggal:</div>
                                <div class="col-7 fw-bold text-dark"><?= date('d M Y', strtotime($startDate)) ?> s/d <?= date('d M Y', strtotime($endDate)) ?></div>
                                
                                <div class="col-5">Status Laporan:</div>
                                <div class="col-7"><span class="badge bg-success">Resmi Terverifikasi</span></div>
                                
                                <div class="col-5">Dicetak Oleh:</div>
                                <div class="col-7 text-dark fw-semibold"><?= htmlspecialchars($_SESSION['user_name']) ?> (Owner)</div>
                                
                                <div class="col-5">Waktu Cetak:</div>
                                <div class="col-7 text-muted"><?= date('d-m-Y H:i:s') ?></div>
                            </div>
                        </div>
                        <p class="text-muted small italic">Laporan ini dibuat secara otomatis oleh sistem FutsalKota Mataram berdasarkan data booking lunas yang sah dalam database.</p>
                    </div>
                </div>
            </div>
            
            <!-- Detailed Bookings List -->
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-receipt text-primary me-2"></i>Rincian Transaksi
                        </h5>
                        
                        <?php if (empty($detailedBookings)): ?>
                            <div class="text-center py-4 text-muted">
                                Tidak ada transaksi terdaftar pada periode ini.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Tanggal</th>
                                            <th>Kode Booking</th>
                                            <th>Penyewa</th>
                                            <th>Lapangan</th>
                                            <th>Jadwal Main</th>
                                            <th>Durasi</th>
                                            <th>Total Harga</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($detailedBookings as $db): ?>
                                            <tr>
                                                <td class="small"><?= date('d-m-Y', strtotime($db['booking_date'])) ?></td>
                                                <td class="fw-semibold text-dark small"><?= htmlspecialchars($db['booking_code']) ?></td>
                                                <td class="small fw-semibold"><?= htmlspecialchars($db['customer_name']) ?></td>
                                                <td>
                                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($db['venue_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.75rem;"><?= htmlspecialchars($db['court_name']) ?></div>
                                                </td>
                                                <td class="small"><?= formatTime($db['start_time']) ?> - <?= formatTime($db['end_time']) ?></td>
                                                <td class="small"><?= $db['duration'] ?> jam</td>
                                                <td class="small fw-semibold text-dark"><?= formatRupiah($db['total_price']) ?></td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1 align-items-start">
                                                        <?= bookingStatusBadge($db['booking_status']) ?>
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
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
