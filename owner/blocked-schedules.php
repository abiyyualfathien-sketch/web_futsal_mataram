<?php
/**
 * FutsalKota Mataram - Kelola Jadwal Blokir (Owner)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['owner']);

$ownerId = currentUserId();

// Process block request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $action = $_POST['action'];
        
        if ($action === 'block') {
            $courtId   = (int)($_POST['court_id'] ?? 0);
            $blockDate = trim($_POST['block_date'] ?? '');
            $startTime = trim($_POST['start_time'] ?? '');
            $endTime   = trim($_POST['end_time'] ?? '');
            $reason    = sanitize($_POST['reason'] ?? '');
            
            // Validate court belongs to owner
            $stmtCheck = $pdo->prepare("
                SELECT c.id FROM courts c 
                JOIN venues v ON v.id = c.venue_id 
                WHERE c.id = ? AND v.owner_id = ?
            ");
            $stmtCheck->execute([$courtId, $ownerId]);
            
            if (!$stmtCheck->fetch()) {
                setFlash('danger', 'Lapangan tidak valid atau Anda tidak memiliki akses.');
            } elseif ($blockDate < date('Y-m-d')) {
                setFlash('danger', 'Tanggal pemblokiran tidak boleh di masa lalu.');
            } elseif ($startTime >= $endTime) {
                setFlash('danger', 'Jam mulai harus sebelum jam selesai.');
            } else {
                try {
                    // Check if there are active bookings in this period
                    $stmtConflict = $pdo->prepare("
                        SELECT COUNT(*) FROM bookings 
                        WHERE court_id = ? AND booking_date = ? 
                        AND booking_status IN ('pending', 'confirmed')
                        AND ? < end_time AND ? > start_time
                    ");
                    $stmtConflict->execute([$courtId, $blockDate, $startTime, $endTime]);
                    $conflictCount = $stmtConflict->fetchColumn();
                    
                    if ($conflictCount > 0) {
                        setFlash('danger', "Terdapat $conflictCount booking aktif/pending pada jadwal tersebut. Batalkan booking terlebih dahulu.");
                    } else {
                        // Insert block schedule
                        $stmtBlock = $pdo->prepare("
                            INSERT INTO blocked_schedules (court_id, block_date, start_time, end_time, reason)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmtBlock->execute([$courtId, $blockDate, $startTime, $endTime, $reason]);
                        setFlash('success', 'Jadwal berhasil diblokir.');
                        redirect('/owner/blocked-schedules.php');
                    }
                } catch (Exception $e) {
                    error_log("Block schedule error: " . $e->getMessage());
                    setFlash('danger', 'Terjadi kesalahan sistem.');
                }
            }
        } elseif ($action === 'unblock') {
            $blockId = (int)($_POST['block_id'] ?? 0);
            
            // Verify block schedule court belongs to owner
            $stmtCheckBlock = $pdo->prepare("
                SELECT bs.id FROM blocked_schedules bs
                JOIN courts c ON c.id = bs.court_id
                JOIN venues v ON v.id = c.venue_id
                WHERE bs.id = ? AND v.owner_id = ?
            ");
            $stmtCheckBlock->execute([$blockId, $ownerId]);
            
            if ($stmtCheckBlock->fetch()) {
                try {
                    $stmtDel = $pdo->prepare("DELETE FROM blocked_schedules WHERE id = ?");
                    $stmtDel->execute([$blockId]);
                    setFlash('success', 'Blokir jadwal berhasil dihapus.');
                    redirect('/owner/blocked-schedules.php');
                } catch (Exception $e) {
                    error_log("Delete block schedule error: " . $e->getMessage());
                    setFlash('danger', 'Gagal membuka blokir jadwal.');
                }
            } else {
                setFlash('danger', 'Jadwal blokir tidak ditemukan.');
            }
        }
    }
}

// Get owner's courts for selection
$stmtCourts = $pdo->prepare("
    SELECT c.id, c.court_name, v.venue_name 
    FROM courts c 
    JOIN venues v ON v.id = c.venue_id 
    WHERE v.owner_id = ? AND c.status = 'active'
    ORDER BY v.venue_name ASC, c.court_name ASC
");
$stmtCourts->execute([$ownerId]);
$courts = $stmtCourts->fetchAll();

// Get existing blocked schedules
$stmtBlocked = $pdo->prepare("
    SELECT bs.*, c.court_name, v.venue_name 
    FROM blocked_schedules bs
    JOIN courts c ON c.id = bs.court_id
    JOIN venues v ON v.id = c.venue_id
    WHERE v.owner_id = ?
    ORDER BY bs.block_date DESC, bs.start_time DESC
");
$stmtBlocked->execute([$ownerId]);
$blockedSchedules = $stmtBlocked->fetchAll();

$pageTitle = 'Kelola Blokir Jadwal (Owner)';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                <i class="bi bi-calendar-x me-2"></i>Kelola Blokir Jadwal Lapangan
            </h1>
            <p class="text-white-50 mb-0 mt-1">Gunakan fitur ini untuk menutup jadwal sewa lapangan sementara (misal: perawatan rutin, hari libur, turnamen).</p>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <div class="row g-4">
            <!-- Left: Block Schedule Form -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); border-top: 4px solid var(--danger);">
                    <div class="card-body p-4">
                        <h5 class="mb-4" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-lock text-danger me-2"></i>Tutup Jadwal Sementara
                        </h5>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="block">
                            <?php csrfField(); ?>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Pilih Lapangan <span class="text-danger">*</span></label>
                                <select name="court_id" class="form-select" required>
                                    <option value="">-- Pilih Lapangan --</option>
                                    <?php foreach ($courts as $court): ?>
                                        <option value="<?= $court['id'] ?>"><?= htmlspecialchars($court['venue_name']) ?> - <?= htmlspecialchars($court['court_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Tanggal Penutupan <span class="text-danger">*</span></label>
                                <input type="date" name="block_date" class="form-control" value="<?= date('Y-m-d') ?>" required min="<?= date('Y-m-d') ?>">
                            </div>
                            
                            <div class="row g-3 mb-3">
                                <div class="col-6">
                                    <label class="form-label fw-semibold small">Jam Mulai <span class="text-danger">*</span></label>
                                    <input type="time" name="start_time" class="form-control" value="08:00" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label fw-semibold small">Jam Selesai <span class="text-danger">*</span></label>
                                    <input type="time" name="end_time" class="form-control" value="23:00" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-semibold small">Alasan Penutupan <span class="text-danger">*</span></label>
                                <input type="text" name="reason" class="form-control" placeholder="Contoh: Perbaikan lampu, libur lebaran, dll." required>
                            </div>
                            
                            <button type="submit" class="btn btn-danger w-100 py-2 fw-semibold">
                                <i class="bi bi-slash-circle me-1"></i>Blokir Jadwal
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Right: Blocked Schedules List -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-clock-history text-primary me-2"></i>Daftar Jadwal Diblokir
                        </h5>
                        
                        <?php if (empty($blockedSchedules)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-check fs-1 mb-2 d-block text-secondary"></i>
                                Tidak ada jadwal yang sedang diblokir saat ini.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Venue & Lapangan</th>
                                            <th>Tanggal</th>
                                            <th>Waktu</th>
                                            <th>Alasan</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($blockedSchedules as $bs): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold text-dark small"><?= htmlspecialchars($bs['venue_name']) ?></div>
                                                    <div class="text-muted small" style="font-size:0.75rem;"><?= htmlspecialchars($bs['court_name']) ?></div>
                                                </td>
                                                <td class="small fw-semibold"><?= formatDate($bs['block_date']) ?></td>
                                                <td class="small"><?= formatTime($bs['start_time']) ?> - <?= formatTime($bs['end_time']) ?></td>
                                                <td class="small italic text-secondary">"<?= htmlspecialchars($bs['reason']) ?>"</td>
                                                <td class="text-end">
                                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membuka kembali jadwal ini?');">
                                                        <input type="hidden" name="action" value="unblock">
                                                        <input type="hidden" name="block_id" value="<?= $bs['id'] ?>">
                                                        <?php csrfField(); ?>
                                                        <button type="submit" class="btn btn-outline-success btn-xs py-1 px-2" style="font-size:0.75rem;">
                                                            <i class="bi bi-unlock"></i> Buka
                                                        </button>
                                                    </form>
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
