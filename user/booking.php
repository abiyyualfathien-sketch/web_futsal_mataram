<?php
/**
 * FutsalKota Mataram - Booking Page (Konfirmasi)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['user']);

$venueId  = (int)($_GET['venue_id'] ?? 0);
$courtId  = (int)($_GET['court_id'] ?? 0);
$date     = trim($_GET['date'] ?? '');
$start    = trim($_GET['start'] ?? '');
$duration = (int)($_GET['duration'] ?? 1);

// Validasi params
if (!$venueId || !$courtId || !$date || !$start || $duration < 1) {
    setFlash('danger', 'Parameter booking tidak lengkap.');
    redirect('/user/check-availability.php');
}

// Get venue & court
$stmt = $pdo->prepare("
    SELECT c.*, v.venue_name, v.address, v.opening_time, v.closing_time
    FROM courts c JOIN venues v ON v.id = c.venue_id
    WHERE c.id = ? AND c.venue_id = ? AND c.status = 'active' AND v.status = 'active'
");
$stmt->execute([$courtId, $venueId]);
$court = $stmt->fetch();

if (!$court) {
    setFlash('danger', 'Lapangan tidak ditemukan.');
    redirect('/user/check-availability.php');
}

$startTime = $start . ':00';
$endTime   = date('H:i:s', strtotime($startTime) + ($duration * 3600));
$totalPrice = $duration * $court['price_per_hour'];

// Validasi tanggal & jam
if ($date < date('Y-m-d')) {
    setFlash('danger', 'Tanggal tidak boleh sebelum hari ini.');
    redirect('/user/check-availability.php');
}
if ($startTime < $court['opening_time'] || $endTime > $court['closing_time']) {
    setFlash('danger', 'Jam booking di luar jam operasional venue.');
    redirect('/user/check-availability.php');
}

$pageTitle = 'Konfirmasi Booking';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;">
                <i class="bi bi-check2-square me-2"></i>Konfirmasi Booking
            </h1>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Stepper -->
        <div class="booking-stepper">
            <div class="stepper-step completed">
                <div class="stepper-circle"><i class="bi bi-check"></i></div>
                <span class="stepper-label">Pilih Venue</span>
            </div>
            <div class="stepper-step completed">
                <div class="stepper-circle"><i class="bi bi-check"></i></div>
                <span class="stepper-label">Pilih Jadwal</span>
            </div>
            <div class="stepper-step active">
                <div class="stepper-circle">3</div>
                <span class="stepper-label">Konfirmasi</span>
            </div>
            <div class="stepper-step">
                <div class="stepper-circle">4</div>
                <span class="stepper-label">Pembayaran</span>
            </div>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-4" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-receipt me-2" style="color:var(--primary);"></i>Detail Booking
                        </h5>
                        
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="text-muted" style="width:40%;">Venue</td>
                                    <td class="fw-semibold"><?= htmlspecialchars($court['venue_name']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Alamat</td>
                                    <td><?= htmlspecialchars($court['address']) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Lapangan</td>
                                    <td class="fw-semibold"><?= htmlspecialchars($court['court_name']) ?> (<?= htmlspecialchars($court['court_type']) ?>)</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Tanggal</td>
                                    <td class="fw-semibold"><?= formatDate($date) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Jam</td>
                                    <td class="fw-semibold"><?= formatTime($startTime) ?> - <?= formatTime($endTime) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Durasi</td>
                                    <td class="fw-semibold"><?= $duration ?> jam</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Harga/Jam</td>
                                    <td><?= formatRupiah($court['price_per_hour']) ?></td>
                                </tr>
                                <tr style="border-top:2px solid var(--gray-200);">
                                    <td class="fw-bold fs-5">Total Bayar</td>
                                    <td class="fw-bold fs-4" style="color:var(--primary);"><?= formatRupiah($totalPrice) ?></td>
                                </tr>
                            </table>
                        </div>
                        
                        <form method="POST" action="<?= BASE_URL ?>/user/booking-process.php" class="mt-3">
                            <input type="hidden" name="venue_id" value="<?= $venueId ?>">
                            <input type="hidden" name="court_id" value="<?= $courtId ?>">
                            <input type="hidden" name="booking_date" value="<?= htmlspecialchars($date) ?>">
                            <input type="hidden" name="start_time" value="<?= htmlspecialchars($startTime) ?>">
                            <input type="hidden" name="end_time" value="<?= htmlspecialchars($endTime) ?>">
                            <input type="hidden" name="duration" value="<?= $duration ?>">
                            <input type="hidden" name="total_price" value="<?= $totalPrice ?>">
                            <?php csrfField(); ?>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Catatan (opsional)</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Contoh: Main futsal rutin, latihan tim kantor..."></textarea>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <a href="<?= BASE_URL ?>/user/check-availability.php?venue_id=<?= $venueId ?>&court_id=<?= $courtId ?>" 
                                   class="btn btn-outline-secondary flex-fill">
                                    <i class="bi bi-arrow-left me-2"></i>Ubah Jadwal
                                </a>
                                <button type="submit" class="btn btn-fkm flex-fill" style="padding:0.7rem;">
                                    <i class="bi bi-check-circle me-2"></i>Konfirmasi Booking
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
