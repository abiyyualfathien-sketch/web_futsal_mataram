<?php
/**
 * FutsalKota Mataram - Kelola Venue (Admin)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['admin']);

// Handle DELETE venue
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $venueId = (int)($_POST['venue_id'] ?? 0);
        if ($venueId > 0) {
            // Check if there are active bookings
            $stmtCheck = $pdo->prepare("
                SELECT COUNT(*) FROM bookings 
                WHERE venue_id = ? AND booking_status IN ('pending', 'confirmed')
            ");
            $stmtCheck->execute([$venueId]);
            $hasBookings = $stmtCheck->fetchColumn() > 0;
            
            if ($hasBookings) {
                setFlash('danger', 'Venue tidak dapat dihapus karena masih memiliki booking aktif/pending.');
            } else {
                try {
                    // Fetch image filename to delete file
                    $stmtImg = $pdo->prepare("SELECT image FROM venues WHERE id = ?");
                    $stmtImg->execute([$venueId]);
                    $oldImage = $stmtImg->fetchColumn();
                    
                    $stmtDel = $pdo->prepare("DELETE FROM venues WHERE id = ?");
                    $stmtDel->execute([$venueId]);
                    
                    if (!empty($oldImage)) {
                        deleteFile(UPLOAD_VENUE . $oldImage);
                    }
                    
                    setFlash('success', 'Venue berhasil dihapus.');
                } catch (Exception $e) {
                    error_log("Delete venue error: " . $e->getMessage());
                    setFlash('danger', 'Gagal menghapus venue. Pastikan tidak ada data lapangan yang terikat.');
                }
            }
        }
    }
    redirect('/admin/venues.php');
}

// Filters & Search
$statusFilter = trim($_GET['status'] ?? 'semua');
$search       = trim($_GET['search'] ?? '');

$query = "
    SELECT v.*, u.name as owner_name, u.email as owner_email,
           (SELECT COUNT(*) FROM courts WHERE venue_id = v.id) as court_count
    FROM venues v
    JOIN users u ON u.id = v.owner_id
    WHERE 1=1
";
$params = [];

if ($statusFilter !== 'semua') {
    $query .= " AND v.status = ?";
    $params[] = $statusFilter;
}
if (!empty($search)) {
    $query .= " AND (v.venue_name LIKE ? OR v.address LIKE ? OR u.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY v.created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$venues = $stmt->fetchAll();

$pageTitle = 'Kelola Venue (Admin)';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                        <i class="bi bi-building me-2"></i>Kelola Semua Venue Futsal
                    </h1>
                    <p class="text-white-50 mb-0 mt-1">Daftarkan dan edit seluruh tempat lapangan futsal serta kepemilikannya.</p>
                </div>
                <a href="<?= BASE_URL ?>/admin/venue-add.php" class="btn btn-hero-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i>Tambah Venue Baru
                </a>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Filters panel -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
            <div class="card-body p-3">
                <form method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold small">Status Venue</label>
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="semua">-- Semua Status --</option>
                            <option value="active" <?= $statusFilter == 'active' ? 'selected' : '' ?>>Aktif</option>
                            <option value="inactive" <?= $statusFilter == 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Cari Venue</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control" placeholder="Nama venue, alamat, nama owner..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-fkm"><i class="bi bi-search"></i></button>
                        </div>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <a href="?" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Venues Table -->
        <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
            <div class="card-body p-4">
                <?php if (empty($venues)): ?>
                    <div class="text-center py-4 text-muted">
                        Tidak ada venue ditemukan.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Venue</th>
                                    <th>Alamat</th>
                                    <th>Owner (Pemilik)</th>
                                    <th>Fasilitas</th>
                                    <th>Status</th>
                                    <th class="text-end">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($venues as $venue): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if ($venue['image']): ?>
                                                    <img src="<?= BASE_URL ?>/uploads/venues/<?= htmlspecialchars($venue['image']) ?>" 
                                                         alt="<?= htmlspecialchars($venue['venue_name']) ?>" 
                                                         class="rounded" style="width:50px;height:50px;object-fit:cover;">
                                                <?php else: ?>
                                                    <div class="rounded bg-light text-muted d-flex align-items-center justify-content-center" style="width:50px;height:50px;">
                                                        <i class="bi bi-building"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($venue['venue_name']) ?></div>
                                                    <small class="text-muted"><i class="bi bi-clock me-1"></i><?= formatTime($venue['opening_time']) ?> - <?= formatTime($venue['closing_time']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="small" style="max-width:200px;"><?= htmlspecialchars($venue['address']) ?></td>
                                        <td>
                                            <div class="fw-semibold text-dark small"><?= htmlspecialchars($venue['owner_name']) ?></div>
                                            <small class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($venue['owner_email']) ?></small>
                                        </td>
                                        <td class="small">
                                            <span class="badge bg-light text-dark border"><?= $venue['court_count'] ?> Lapangan</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $venue['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($venue['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <a href="<?= BASE_URL ?>/admin/courts.php?venue_id=<?= $venue['id'] ?>" class="btn btn-outline-primary btn-xs py-1 px-2" style="font-size:0.75rem;" title="Kelola Lapangan">
                                                    <i class="bi bi-grid-fill me-1"></i>Lapangan
                                                </a>
                                                <a href="<?= BASE_URL ?>/admin/venue-edit.php?id=<?= $venue['id'] ?>" class="btn btn-outline-secondary btn-xs py-1 px-2" style="font-size:0.75rem;" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus venue ini? Lapangan di dalamnya juga akan terhapus.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="venue_id" value="<?= $venue['id'] ?>">
                                                    <?php csrfField(); ?>
                                                    <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" style="font-size:0.75rem;" title="Hapus">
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
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
