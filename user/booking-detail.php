<?php
/**
 * FutsalKota Mataram - Detail Booking
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['user']);

$bookingId = (int)($_GET['id'] ?? 0);

if ($bookingId <= 0) {
    setFlash('danger', 'Booking ID tidak valid.');
    redirect('/user/my-bookings.php');
}

// Get booking details with venue and court info
$stmt = $pdo->prepare("
    SELECT b.*, c.court_name, c.court_type, v.venue_name, v.address, v.phone as venue_phone,
           p.proof_image, p.payment_method, p.payment_date, p.admin_note
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    LEFT JOIN payments p ON p.booking_id = b.id AND p.status != 'rejected'
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$bookingId, currentUserId()]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlash('danger', 'Booking tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('/user/my-bookings.php');
}

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } elseif ($booking['booking_status'] === 'pending' && $booking['payment_status'] === 'unpaid') {
        try {
            $pdo->beginTransaction();
            
            // Update booking status
            $stmtCancel = $pdo->prepare("UPDATE bookings SET booking_status = 'cancelled' WHERE id = ?");
            $stmtCancel->execute([$bookingId]);
            
            // Create notification
            createNotification($pdo, currentUserId(), 'Booking Dibatalkan', 
                "Booking Anda dengan kode {$booking['booking_code']} telah berhasil dibatalkan.");
                
            // Notify owner
            $stmtOwner = $pdo->prepare("SELECT owner_id FROM venues WHERE id = ?");
            $stmtOwner->execute([$booking['venue_id']]);
            $ownerId = $stmtOwner->fetchColumn();
            if ($ownerId) {
                createNotification($pdo, $ownerId, 'Booking Dibatalkan oleh User', 
                    "Booking dengan kode {$booking['booking_code']} di venue Anda telah dibatalkan oleh penyewa.");
            }
            
            $pdo->commit();
            setFlash('success', 'Booking berhasil dibatalkan.');
            redirect('/user/booking-detail.php?id=' . $bookingId);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Cancel booking error: " . $e->getMessage());
            setFlash('danger', 'Gagal membatalkan booking. Silakan coba lagi.');
        }
    } else {
        setFlash('danger', 'Booking ini tidak dapat dibatalkan.');
    }
}

$pageTitle = 'Detail Booking - ' . $booking['booking_code'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-white text-dark mb-2">Kode: <?= htmlspecialchars($booking['booking_code']) ?></span>
                    <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                        Detail Booking Lapangan
                    </h1>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>/user/my-bookings.php" class="btn btn-light btn-sm text-dark fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i>Kembali
                    </a>
                    <a href="<?= BASE_URL ?>/user/invoice.php?id=<?= $booking['id'] ?>" target="_blank" class="btn btn-outline-light btn-sm fw-semibold">
                        <i class="bi bi-printer me-1"></i>Cetak Invoice
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <div class="row g-4">
            <!-- Booking Info Card -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-info-circle text-primary me-2"></i>Informasi Booking
                            </h5>
                            <div class="d-flex gap-2">
                                <?= bookingStatusBadge($booking['booking_status']) ?>
                                <?= paymentStatusBadge($booking['payment_status']) ?>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-borderless align-middle">
                                <tr>
                                    <td class="text-muted" style="width:35%;">Venue</td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($booking['venue_name']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Alamat</td>
                                    <td class="text-secondary"><?= htmlspecialchars($booking['address']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Kontak Venue</td>
                                    <td><a href="tel:<?= $booking['venue_phone'] ?>" class="text-primary fw-semibold"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($booking['venue_phone']) ?></a></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Lapangan</td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($booking['court_name']) ?> (<?= htmlspecialchars($booking['court_type']) ?>)</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Tanggal Main</td>
                                    <td class="fw-semibold text-dark"><?= formatDate($booking['booking_date']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Waktu / Durasi</td>
                                    <td class="fw-semibold text-dark">
                                        <?= formatTime($booking['start_time']) ?> - <?= formatTime($booking['end_time']) ?> 
                                        <span class="text-muted font-normal"> (<?= $booking['duration'] ?> Jam)</span>
                                    </td>
                                </tr>
                                <?php if ($booking['notes']): ?>
                                <tr>
                                    <td class="text-muted">Catatan Anda</td>
                                    <td class="text-secondary italic">"<?= htmlspecialchars($booking['notes']) ?>"</td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td class="text-muted">Dibuat Pada</td>
                                    <td class="text-muted"><?= formatDateTime($booking['created_at']) ?></td>
                                </tr>
                                <tr style="border-top:1px solid var(--gray-200);">
                                    <td class="fw-bold text-dark fs-5 pt-3">Total Tagihan</td>
                                    <td class="fw-bold fs-4 pt-3 text-success"><?= formatRupiah($booking['total_price']) ?></td>
                                </tr>
                            </table>
                        </div>
                        
                        <!-- Actions -->
                        <?php if ($booking['booking_status'] === 'pending' && $booking['payment_status'] === 'unpaid'): ?>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="text-muted small"><i class="bi bi-info-circle me-1"></i>Anda dapat membatalkan booking ini sebelum membayar.</span>
                                <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan booking ini?');">
                                    <input type="hidden" name="action" value="cancel">
                                    <?php csrfField(); ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">
                                        <i class="bi bi-x-circle me-1"></i>Batalkan Booking
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($booking['admin_note']): ?>
                <div class="card border-0 shadow-sm bg-light-danger mb-4" style="border-radius:var(--radius-lg); border-left: 4px solid var(--danger);">
                    <div class="card-body p-4">
                        <h6 class="text-danger fw-bold"><i class="bi bi-exclamation-octagon me-2"></i>Catatan Konfirmasi Pembayaran</h6>
                        <p class="mb-0 text-secondary"><?= htmlspecialchars($booking['admin_note']) ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Payment Card / Upload Proof -->
            <div class="col-lg-5">
                <?php if ($booking['payment_status'] === 'unpaid' || $booking['payment_status'] === 'rejected'): ?>
                    <!-- Bank Accounts & Upload Form -->
                    <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                        <div class="card-body p-4">
                            <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                                <i class="bi bi-wallet2 text-primary me-2"></i>Petunjuk Pembayaran
                            </h5>
                            <p class="text-muted small">Silakan transfer sesuai total tagihan ke salah satu rekening bank resmi FutsalKota Mataram berikut:</p>
                            
                            <!-- Bank Accounts Grid -->
                            <div class="mb-4">
                                <div class="p-3 mb-2 bg-light rounded d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-primary text-white mb-1">Bank NTB Syariah</span>
                                        <div class="fw-bold fs-6 text-dark">012-02-09876-01-2</div>
                                        <small class="text-muted">a.n. FutsalKota Mataram</small>
                                    </div>
                                    <button class="btn btn-outline-secondary btn-sm" onclick="navigator.clipboard.writeText('0120209876012'); alert('Nomor rekening disalin!')">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                </div>
                                <div class="p-3 bg-light rounded d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-success text-white mb-1">Bank Mandiri</span>
                                        <div class="fw-bold fs-6 text-dark">161-00-0987654-3</div>
                                        <small class="text-muted">a.n. FutsalKota Mataram</small>
                                    </div>
                                    <button class="btn btn-outline-secondary btn-sm" onclick="navigator.clipboard.writeText('1610009876543'); alert('Nomor rekening disalin!')">
                                        <i class="bi bi-clipboard"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                                <i class="bi bi-cloud-upload text-primary me-2"></i>Upload Bukti Pembayaran
                            </h5>
                            
                            <form method="POST" action="<?= BASE_URL ?>/user/payment-process.php" enctype="multipart/form-data">
                                <input type="hidden" name="booking_id" value="<?= $booking['id'] ?>">
                                <?php csrfField(); ?>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Metode Transfer <span class="text-danger">*</span></label>
                                    <select name="payment_method" class="form-select" required>
                                        <option value="">-- Pilih Rekening Tujuan --</option>
                                        <option value="Bank NTB Syariah">Bank NTB Syariah (012-02-09876-01-2)</option>
                                        <option value="Bank Mandiri">Bank Mandiri (161-00-0987654-3)</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Jumlah Transfer (Rp) <span class="text-danger">*</span></label>
                                    <input type="number" name="amount" class="form-control" value="<?= (int)$booking['total_price'] ?>" required min="1000">
                                    <small class="text-muted">Pastikan jumlah transfer sama persis dengan total tagihan.</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Bukti Transfer (Gambar) <span class="text-danger">*</span></label>
                                    <input type="file" name="proof_image" class="form-control" accept="image/*" required>
                                    <small class="text-muted d-block mt-1">Format: JPG, JPEG, PNG, WebP. Maks 2MB.</small>
                                </div>
                                
                                <button type="submit" class="btn btn-fkm w-100 py-2 mt-2">
                                    <i class="bi bi-upload me-2"></i>Kirim Bukti Pembayaran
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Payment Status & Proof Preview -->
                    <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                        <div class="card-body p-4 text-center">
                            <h5 class="mb-4 text-start" style="font-family:var(--font-heading);font-weight:700;">
                                <i class="bi bi-credit-card text-primary me-2"></i>Status Pembayaran
                            </h5>
                            
                            <div class="p-3 mb-4 rounded bg-light text-start">
                                <div class="row g-2 small">
                                    <div class="col-5 text-muted">Metode</div>
                                    <div class="col-7 fw-semibold text-dark"><?= htmlspecialchars($booking['payment_method']) ?></div>
                                    
                                    <div class="col-5 text-muted">Tanggal Bayar</div>
                                    <div class="col-7 text-dark"><?= $booking['payment_date'] ? formatDateTime($booking['payment_date']) : '-' ?></div>
                                </div>
                            </div>
                            
                            <?php if ($booking['proof_image']): ?>
                                <h6 class="text-start mb-2 small fw-semibold">Bukti Transfer:</h6>
                                <div class="border rounded p-2 bg-light mb-3">
                                    <img src="<?= BASE_URL ?>/uploads/payments/<?= htmlspecialchars($booking['proof_image']) ?>" 
                                         alt="Bukti Transfer" class="img-fluid rounded shadow-sm" style="max-height:300px;object-fit:contain;">
                                </div>
                                <a href="<?= BASE_URL ?>/uploads/payments/<?= htmlspecialchars($booking['proof_image']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-fullscreen me-1"></i>Lihat Ukuran Penuh
                                </a>
                            <?php else: ?>
                                <div class="text-muted italic py-4">
                                    <i class="bi bi-image-fill fs-1 d-block mb-2 text-secondary"></i>
                                    Bukti transfer tidak tersedia (mungkin disetujui langsung oleh Admin).
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
