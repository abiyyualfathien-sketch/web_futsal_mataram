<?php
/**
 * FutsalKota Mataram - Kelola Lapangan (Owner)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['owner']);

$ownerId = currentUserId();
$venueId = (int)($_GET['venue_id'] ?? 0);

if ($venueId <= 0) {
    setFlash('danger', 'ID Venue tidak valid.');
    redirect('/owner/my-venues.php');
}

// Verify venue ownership
$stmtVenue = $pdo->prepare("SELECT * FROM venues WHERE id = ? AND owner_id = ?");
$stmtVenue->execute([$venueId, $ownerId]);
$venue = $stmtVenue->fetch();

if (!$venue) {
    setFlash('danger', 'Venue tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('/owner/my-venues.php');
}

$editMode = false;
$editCourt = null;
$courtId = (int)($_GET['court_id'] ?? 0);

if ($courtId > 0 && isset($_GET['action']) && $_GET['action'] === 'edit') {
    $stmtEC = $pdo->prepare("SELECT * FROM courts WHERE id = ? AND venue_id = ?");
    $stmtEC->execute([$courtId, $venueId]);
    $editCourt = $stmtEC->fetch();
    if ($editCourt) {
        $editMode = true;
    }
}

// Process POST requests (Add / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add' || $action === 'edit') {
            $courtName    = sanitize($_POST['court_name']);
            $courtType    = sanitize($_POST['court_type']);
            $pricePerHour = (float)($_POST['price_per_hour'] ?? 0);
            $status       = sanitize($_POST['status'] ?? 'active');
            
            $errors = [];
            if (empty($courtName)) $errors[] = "Nama lapangan wajib diisi.";
            if (empty($courtType)) $errors[] = "Tipe lapangan wajib diisi.";
            if ($pricePerHour <= 0) $errors[] = "Harga sewa per jam harus lebih dari 0.";
            
            if (empty($errors)) {
                try {
                    if ($action === 'add') {
                        $stmtAdd = $pdo->prepare("
                            INSERT INTO courts (venue_id, court_name, court_type, price_per_hour, status)
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmtAdd->execute([$venueId, $courtName, $courtType, $pricePerHour, $status]);
                        setFlash('success', 'Lapangan baru berhasil ditambahkan.');
                    } else {
                        $stmtUpdate = $pdo->prepare("
                            UPDATE courts 
                            SET court_name = ?, court_type = ?, price_per_hour = ?, status = ?
                            WHERE id = ? AND venue_id = ?
                        ");
                        $stmtUpdate->execute([$courtName, $courtType, $pricePerHour, $status, $courtId, $venueId]);
                        setFlash('success', 'Lapangan berhasil diperbarui.');
                    }
                    redirect('/owner/courts.php?venue_id=' . $venueId);
                } catch (Exception $e) {
                    error_log("Save court error: " . $e->getMessage());
                    setFlash('danger', 'Terjadi kesalahan sistem saat menyimpan data.');
                }
            } else {
                setFlash('danger', implode('<br>', $errors));
            }
        } elseif ($action === 'delete') {
            $deleteId = (int)($_POST['delete_id'] ?? 0);
            if ($deleteId > 0) {
                // Check if court has active/confirmed bookings
                $stmtCheck = $pdo->prepare("
                    SELECT COUNT(*) FROM bookings 
                    WHERE court_id = ? AND booking_status IN ('pending', 'confirmed')
                ");
                $stmtCheck->execute([$deleteId]);
                $hasBookings = $stmtCheck->fetchColumn() > 0;
                
                if ($hasBookings) {
                    setFlash('danger', 'Lapangan tidak bisa dihapus karena masih memiliki booking aktif/pending.');
                } else {
                    try {
                        $stmtDel = $pdo->prepare("DELETE FROM courts WHERE id = ? AND venue_id = ?");
                        $stmtDel->execute([$deleteId, $venueId]);
                        setFlash('success', 'Lapangan berhasil dihapus.');
                        redirect('/owner/courts.php?venue_id=' . $venueId);
                    } catch (Exception $e) {
                        error_log("Delete court error: " . $e->getMessage());
                        setFlash('danger', 'Gagal menghapus lapangan.');
                    }
                }
            }
        }
    }
}

// Fetch all courts for this venue
$stmtCourts = $pdo->prepare("SELECT * FROM courts WHERE venue_id = ? ORDER BY court_name ASC");
$stmtCourts->execute([$venueId]);
$courts = $stmtCourts->fetchAll();

$pageTitle = 'Kelola Lapangan - ' . $venue['venue_name'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="badge bg-white text-dark mb-2">Venue: <?= htmlspecialchars($venue['venue_name']) ?></span>
                    <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                        Kelola Lapangan Futsal
                    </h1>
                </div>
                <a href="<?= BASE_URL ?>/owner/my-venues.php" class="btn btn-light btn-sm fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <div class="row g-4">
            <!-- Left Panel: Courts List -->
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-list text-primary me-2"></i>Daftar Lapangan
                        </h5>
                        
                        <?php if (empty($courts)): ?>
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-grid-3x3 fs-1 mb-2 d-block text-secondary"></i>
                                Belum ada lapangan yang ditambahkan ke venue ini.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr class="text-muted small">
                                            <th>Nama Lapangan</th>
                                            <th>Tipe</th>
                                            <th>Harga / Jam</th>
                                            <th>Status</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($courts as $court): ?>
                                            <tr>
                                                <td class="fw-semibold text-dark"><?= htmlspecialchars($court['court_name']) ?></td>
                                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($court['court_type']) ?></span></td>
                                                <td class="fw-semibold text-success"><?= formatRupiah($court['price_per_hour']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $court['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                        <?= ucfirst($court['status']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    <div class="d-inline-flex gap-1">
                                                        <a href="?venue_id=<?= $venueId ?>&court_id=<?= $court['id'] ?>&action=edit" class="btn btn-outline-secondary btn-xs py-1 px-2" style="font-size:0.75rem;">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus lapangan ini?');">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="delete_id" value="<?= $court['id'] ?>">
                                                            <?php csrfField(); ?>
                                                            <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" style="font-size:0.75rem;">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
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
            
            <!-- Right Panel: Add / Edit Form -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg); border-top: 4px solid var(--primary);">
                    <div class="card-body p-4">
                        <h5 class="mb-4" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-plus-circle text-primary me-2"></i><?= $editMode ? 'Edit Lapangan' : 'Tambah Lapangan Baru' ?>
                        </h5>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="<?= $editMode ? 'edit' : 'add' ?>">
                            <?php csrfField(); ?>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Nama Lapangan <span class="text-danger">*</span></label>
                                <input type="text" name="court_name" class="form-control" placeholder="Contoh: Lapangan A, Lapangan Utama" 
                                       value="<?= $editMode ? htmlspecialchars($editCourt['court_name']) : '' ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Tipe Permukaan <span class="text-danger">*</span></label>
                                <select name="court_type" class="form-select" required>
                                    <option value="">-- Pilih Tipe Lapangan --</option>
                                    <option value="Rumput Sintetis" <?= $editMode && $editCourt['court_type'] === 'Rumput Sintetis' ? 'selected' : '' ?>>Rumput Sintetis</option>
                                    <option value="Vinyl" <?= $editMode && $editCourt['court_type'] === 'Vinyl' ? 'selected' : '' ?>>Vinyl</option>
                                    <option value="Interlock" <?= $editMode && $editCourt['court_type'] === 'Interlock' ? 'selected' : '' ?>>Interlock</option>
                                    <option value="Semen" <?= $editMode && $editCourt['court_type'] === 'Semen' ? 'selected' : '' ?>>Semen</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Tarif Sewa Per Jam (Rp) <span class="text-danger">*</span></label>
                                <input type="number" name="price_per_hour" class="form-control" placeholder="Contoh: 100000" 
                                       value="<?= $editMode ? (int)$editCourt['price_per_hour'] : '' ?>" required min="1000">
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-semibold small">Status Keaktifan</label>
                                <select name="status" class="form-select">
                                    <option value="active" <?= $editMode && $editCourt['status'] === 'active' ? 'selected' : '' ?>>Aktif (Dapat Disewa)</option>
                                    <option value="inactive" <?= $editMode && $editCourt['status'] === 'inactive' ? 'selected' : '' ?>>Non-Aktif (Tutup sementara)</option>
                                </select>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <?php if ($editMode): ?>
                                    <a href="?venue_id=<?= $venueId ?>" class="btn btn-outline-secondary flex-fill">Batal</a>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-fkm flex-fill">
                                    <i class="bi bi-check-circle me-1"></i><?= $editMode ? 'Simpan Lapangan' : 'Tambahkan Lapangan' ?>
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
