<?php
/**
 * FutsalKota Mataram - Kelola Booking (Admin)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['admin']);

// Handle status updates (Approve / Reject / Cancel / Complete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $action    = $_POST['action'];
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $note      = sanitize($_POST['note'] ?? '');
        
        // Fetch booking to verify existence
        $stmtCheck = $pdo->prepare("
            SELECT b.*, u.name as customer_name, v.venue_name, v.owner_id
            FROM bookings b 
            JOIN venues v ON v.id = b.venue_id 
            JOIN users u ON u.id = b.user_id
            WHERE b.id = ?
        ");
        $stmtCheck->execute([$bookingId]);
        $booking = $stmtCheck->fetch();
        
        if ($booking) {
            try {
                $pdo->beginTransaction();
                
                if ($action === 'approve') {
                    // Update latest pending payment
                    $stmtP = $pdo->prepare("UPDATE payments SET status = 'confirmed', admin_note = ? WHERE booking_id = ? AND status = 'pending'");
                    $stmtP->execute([$note, $bookingId]);
                    
                    // Update booking status
                    $stmtB = $pdo->prepare("UPDATE bookings SET payment_status = 'paid', booking_status = 'confirmed' WHERE id = ?");
                    $stmtB->execute([$bookingId]);
                    
                    // Create notification for user
                    createNotification($pdo, $booking['user_id'], 'Pembayaran Dikonfirmasi', 
                        "Pembayaran untuk booking {$booking['booking_code']} di {$booking['venue_name']} telah dikonfirmasi oleh Admin. Selamat bermain!");
                    
                    // Notify Owner
                    if ($booking['owner_id']) {
                        createNotification($pdo, $booking['owner_id'], 'Pembayaran Dikonfirmasi oleh Admin', 
                            "Pembayaran booking {$booking['booking_code']} di venue Anda telah dikonfirmasi oleh Admin.");
                    }
                        
                    setFlash('success', 'Pembayaran berhasil dikonfirmasi.');
                } elseif ($action === 'reject') {
                    // Update latest pending payment
                    $stmtP = $pdo->prepare("UPDATE payments SET status = 'rejected', admin_note = ? WHERE booking_id = ? AND status = 'pending'");
                    $stmtP->execute([$note, $bookingId]);
                    
                    // Update booking status
                    $stmtB = $pdo->prepare("UPDATE bookings SET payment_status = 'rejected' WHERE id = ?");
                    $stmtB->execute([$bookingId]);
                    
                    // Create notification for user
                    createNotification($pdo, $booking['user_id'], 'Pembayaran Ditolak', 
                        "Pembayaran untuk booking {$booking['booking_code']} ditolak oleh Admin. Catatan: $note.");
                        
                    setFlash('warning', 'Pembayaran ditolak.');
                } elseif ($action === 'cancel') {
                    // Cancel booking
                    $stmtB = $pdo->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE id = ?");
                    $stmtB->execute([$bookingId]);
                    
                    createNotification($pdo, $booking['user_id'], 'Booking Dibatalkan oleh Admin', 
                        "Booking Anda dengan kode {$booking['booking_code']} di {$booking['venue_name']} telah dibatalkan oleh Admin.");
                        
                    // Notify Owner
                    if ($booking['owner_id']) {
                        createNotification($pdo, $booking['owner_id'], 'Booking Dibatalkan oleh Admin', 
                            "Booking dengan kode {$booking['booking_code']} di venue Anda telah dibatalkan oleh Admin.");
                    }
                    
                    setFlash('info', 'Booking berhasil dibatalkan.');
                } elseif ($action === 'complete') {
                    // Complete booking
                    $stmtB = $pdo->prepare("UPDATE bookings SET booking_status = 'completed' WHERE id = ?");
                    $stmtB->execute([$bookingId]);
                    
                    createNotification($pdo, $booking['user_id'], 'Booking Selesai', 
                        "Status booking {$booking['booking_code']} di {$booking['venue_name']} diset Selesai (Completed).");
                        
                    setFlash('success', 'Booking diselesaikan.');
                }
                
                $pdo->commit();
                redirect('/admin/bookings.php?id=' . $bookingId);
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log("Update booking status admin error: " . $e->getMessage());
                setFlash('danger', 'Gagal memproses pembaruan status.');
            }
        } else {
            setFlash('danger', 'Booking tidak ditemukan.');
        }
    }
}

// Filters & Search
$statusFilter  = trim($_GET['status'] ?? 'semua');
$paymentFilter = trim($_GET['payment'] ?? 'semua');
$search        = trim($_GET['search'] ?? '');

// Build query
$query = "
    SELECT b.*, c.court_name, v.venue_name, u.name as customer_name, u.phone as customer_phone
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    JOIN users u ON u.id = b.user_id
    WHERE 1=1
";
$params = [];

if ($statusFilter !== 'semua') {
    $query .= " AND b.booking_status = ?";
    $params[] = $statusFilter;
}
if ($paymentFilter !== 'semua') {
    $query .= " AND b.payment_status = ?";
    $params[] = $paymentFilter;
}
if (!empty($search)) {
    $query .= " AND (b.booking_code LIKE ? OR u.name LIKE ? OR v.venue_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY b.booking_date DESC, b.start_time DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Detail view
$detailBooking = null;
$detailPayment = null;
$detailId = (int)($_GET['id'] ?? 0);
if ($detailId > 0) {
    $stmtDetail = $pdo->prepare("
        SELECT b.*, c.court_name, c.court_type, v.venue_name, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
        FROM bookings b
        JOIN courts c ON c.id = b.court_id
        JOIN venues v ON v.id = b.venue_id
        JOIN users u ON u.id = b.user_id
        WHERE b.id = ?
    ");
    $stmtDetail->execute([$detailId]);
    $detailBooking = $stmtDetail->fetch();
    
    if ($detailBooking) {
        // Fetch latest payment proof
        $stmtPay = $pdo->prepare("SELECT * FROM payments WHERE booking_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmtPay->execute([$detailId]);
        $detailPayment = $stmtPay->fetch();
    }
}

$pageTitle = 'Kelola Semua Booking (Admin)';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                <i class="bi bi-calendar-range me-2"></i>Semua Booking Transaksi
            </h1>
            <p class="text-white-50 mb-0 mt-1">Kelola dan pantau seluruh transaksi booking lapangan futsal di platform.</p>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Filters panel -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
            <div class="card-body p-3">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Status Booking</label>
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="semua">-- Semua Status --</option>
                            <option value="pending" <?= $statusFilter == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= $statusFilter == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="cancelled" <?= $statusFilter == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            <option value="completed" <?= $statusFilter == 'completed' ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Status Pembayaran</label>
                        <select name="payment" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="semua">-- Semua Status --</option>
                            <option value="unpaid" <?= $paymentFilter == 'unpaid' ? 'selected' : '' ?>>Belum Bayar</option>
                            <option value="waiting_confirmation" <?= $paymentFilter == 'waiting_confirmation' ? 'selected' : '' ?>>Menunggu Konfirmasi</option>
                            <option value="paid" <?= $paymentFilter == 'paid' ? 'selected' : '' ?>>Lunas</option>
                            <option value="rejected" <?= $paymentFilter == 'rejected' ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Cari Pesanan</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control" placeholder="Kode, penyewa, venue..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-fkm"><i class="bi bi-search"></i></button>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="?" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Left: Bookings Table -->
            <div class="col-lg-<?= $detailBooking ? '7' : '12' ?>">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-list-task text-primary me-2"></i>Daftar Booking Masuk
                        </h5>
                        
                        <?php if (empty($bookings)): ?>
                            <div class="text-center py-5 text-muted">
                                Tidak ada booking yang sesuai dengan kriteria.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Kode</th>
                                            <th>Penyewa</th>
                                            <th>Venue / Lapangan</th>
                                            <th>Jadwal Main</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookings as $b): ?>
                                            <tr class="<?= $detailId == $b['id'] ? 'table-success' : '' ?>">
                                                <td class="fw-semibold text-dark small"><?= htmlspecialchars($b['booking_code']) ?></td>
                                                <td>
                                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($b['customer_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.7rem;"><?= htmlspecialchars($b['customer_phone'] ?? '-') ?></div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($b['venue_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.75rem;"><?= htmlspecialchars($b['court_name']) ?></div>
                                                </td>
                                                <td class="small">
                                                    <div><?= date('d M Y', strtotime($b['booking_date'])) ?></div>
                                                    <div class="text-muted" style="font-size:0.7rem;"><?= formatTime($b['start_time']) ?> - <?= formatTime($b['end_time']) ?></div>
                                                </td>
                                                <td>
                                                    <div class="d-flex flex-column gap-1 align-items-start">
                                                        <?= bookingStatusBadge($b['booking_status']) ?>
                                                        <?= paymentStatusBadge($b['payment_status']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <a href="?id=<?= $b['id'] ?>&status=<?= $statusFilter ?>&payment=<?= $paymentFilter ?>&search=<?= urlencode($search) ?>" class="btn btn-fkm btn-xs py-1 px-2" style="font-size:0.75rem;">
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
            
            <!-- Right: Detail Panel / Actions -->
            <?php if ($detailBooking): ?>
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); border-top: 4px solid var(--primary); position: sticky; top: 90px;">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                    <i class="bi bi-file-earmark-text text-primary me-2"></i>Verifikasi Admin
                                </h5>
                                <a href="?status=<?= $statusFilter ?>&payment=<?= $paymentFilter ?>&search=<?= urlencode($search) ?>" class="btn-close"></a>
                            </div>
                            
                            <div class="mb-4 p-3 bg-light rounded text-secondary small">
                                <div class="row g-2">
                                    <div class="col-5">Kode Booking</div>
                                    <div class="col-7 fw-bold text-dark"><?= htmlspecialchars($detailBooking['booking_code']) ?></div>
                                    
                                    <div class="col-5">Pelanggan</div>
                                    <div class="col-7 text-dark"><?= htmlspecialchars($detailBooking['customer_name']) ?> (<?= htmlspecialchars($detailBooking['customer_phone'] ?? '-') ?>)</div>
                                    
                                    <div class="col-5">Venue</div>
                                    <div class="col-7 text-dark"><?= htmlspecialchars($detailBooking['venue_name']) ?> - <?= htmlspecialchars($detailBooking['court_name']) ?></div>
                                    
                                    <div class="col-5">Jadwal</div>
                                    <div class="col-7 text-dark fw-semibold"><?= formatDate($detailBooking['booking_date']) ?> (<?= formatTime($detailBooking['start_time']) ?> - <?= formatTime($detailBooking['end_time']) ?>)</div>
                                    
                                    <div class="col-5">Tagihan</div>
                                    <div class="col-7 fw-bold text-success fs-6"><?= formatRupiah($detailBooking['total_price']) ?></div>
                                </div>
                            </div>
                            
                            <!-- Payment verification area if waiting confirmation -->
                            <?php if ($detailBooking['payment_status'] === 'waiting_confirmation' && $detailPayment): ?>
                                <h6 class="fw-bold mb-2 small"><i class="bi bi-cash-stack text-warning me-1"></i>Verifikasi Pembayaran:</h6>
                                <div class="bg-light p-3 border rounded mb-3 text-center">
                                    <div class="row g-1 text-start mb-3 small">
                                        <div class="col-5 text-muted">Metode:</div>
                                        <div class="col-7 fw-semibold"><?= htmlspecialchars($detailPayment['payment_method']) ?></div>
                                        <div class="col-5 text-muted">Jumlah Bayar:</div>
                                        <div class="col-7 fw-bold text-primary"><?= formatRupiah($detailPayment['amount']) ?></div>
                                        <div class="col-5 text-muted">Tanggal Upload:</div>
                                        <div class="col-7"><?= formatDateTime($detailPayment['payment_date']) ?></div>
                                    </div>
                                    
                                    <?php if ($detailPayment['proof_image']): ?>
                                        <img src="<?= BASE_URL ?>/uploads/payments/<?= htmlspecialchars($detailPayment['proof_image']) ?>" 
                                             alt="Bukti Transfer" class="img-fluid rounded mb-3 border shadow-sm" style="max-height:220px;object-fit:contain;">
                                        <div class="d-block mb-3">
                                            <a href="<?= BASE_URL ?>/uploads/payments/<?= htmlspecialchars($detailPayment['proof_image']) ?>" target="_blank" class="btn btn-xs btn-outline-secondary">
                                                <i class="bi bi-fullscreen me-1"></i>Lihat Gambar Penuh
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Decision Form -->
                                    <form method="POST">
                                        <input type="hidden" name="booking_id" value="<?= $detailBooking['id'] ?>">
                                        <?php csrfField(); ?>
                                        
                                        <div class="mb-3 text-start">
                                            <label class="form-label small fw-semibold">Catatan dari Admin (opsional)</label>
                                            <textarea name="note" class="form-control form-control-sm" rows="2" placeholder="Catatan konfirmasi atau alasan penolakan..."></textarea>
                                        </div>
                                        
                                        <div class="d-flex gap-2">
                                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm flex-fill fw-bold" onclick="return confirm('Apakah Anda yakin ingin MENOLAK pembayaran ini?');">
                                                <i class="bi bi-x-circle me-1"></i>Tolak Pembayaran
                                            </button>
                                            <button type="submit" name="action" value="approve" class="btn btn-success btn-sm flex-fill fw-bold" onclick="return confirm('Apakah Anda yakin ingin MENYETUJUI pembayaran ini?');">
                                                <i class="bi bi-check-circle me-1"></i>Setujui & Lunas
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Control options -->
                            <h6 class="fw-bold mb-2 small"><i class="bi bi-gear-fill text-secondary me-1"></i>Aksi Pengelola:</h6>
                            <div class="d-grid gap-2">
                                <?php if ($detailBooking['booking_status'] === 'confirmed'): ?>
                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menyelesaikan sewa ini?');">
                                        <input type="hidden" name="booking_id" value="<?= $detailBooking['id'] ?>">
                                        <input type="hidden" name="action" value="complete">
                                        <?php csrfField(); ?>
                                        <button type="submit" class="btn btn-outline-primary btn-sm w-100 fw-bold">
                                            <i class="bi bi-trophy me-1"></i>Selesaikan Booking
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if (in_array($detailBooking['booking_status'], ['pending', 'confirmed'])): ?>
                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan sewa ini?');">
                                        <input type="hidden" name="booking_id" value="<?= $detailBooking['id'] ?>">
                                        <input type="hidden" name="action" value="cancel">
                                        <?php csrfField(); ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-bold">
                                            <i class="bi bi-x-octagon me-1"></i>Batalkan Booking
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <a href="<?= BASE_URL ?>/user/invoice.php?id=<?= $detailBooking['id'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-printer me-1"></i>Cetak Invoice
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
