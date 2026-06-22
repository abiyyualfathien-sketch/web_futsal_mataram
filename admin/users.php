<?php
/**
 * FutsalKota Mataram - Kelola Pengguna (Admin)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['admin']);

$currentUserId = currentUserId();

// Process actions (Change Role / Toggle Status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $action = $_POST['action'];
        $targetUserId = (int)($_POST['user_id'] ?? 0);
        
        if ($targetUserId > 0) {
            // Prevent changing own role or status
            if ($targetUserId === $currentUserId) {
                setFlash('danger', 'Anda tidak dapat mengubah status atau peran akun Anda sendiri.');
            } else {
                if ($action === 'change_role') {
                    $newRole = sanitize($_POST['role'] ?? '');
                    if (in_array($newRole, ['user', 'owner', 'admin'])) {
                        try {
                            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                            $stmt->execute([$newRole, $targetUserId]);
                            setFlash('success', 'Peran pengguna berhasil diperbarui.');
                        } catch (Exception $e) {
                            error_log("Change role error: " . $e->getMessage());
                            setFlash('danger', 'Gagal memperbarui peran.');
                        }
                    }
                } elseif ($action === 'toggle_status') {
                    try {
                        // Get current status
                        $stmtCheck = $pdo->prepare("SELECT status FROM users WHERE id = ?");
                        $stmtCheck->execute([$targetUserId]);
                        $currentStatus = $stmtCheck->fetchColumn();
                        
                        $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';
                        
                        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                        $stmt->execute([$newStatus, $targetUserId]);
                        setFlash('success', 'Status pengguna berhasil diubah.');
                    } catch (Exception $e) {
                        error_log("Toggle status error: " . $e->getMessage());
                        setFlash('danger', 'Gagal mengubah status.');
                    }
                }
            }
        }
    }
    redirect('/admin/users.php');
}

// Search and filters
$roleFilter = trim($_GET['role'] ?? 'semua');
$search     = trim($_GET['search'] ?? '');

$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($roleFilter !== 'semua') {
    $query .= " AND role = ?";
    $params[] = $roleFilter;
}

if (!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Kelola Pengguna (Admin)';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                <i class="bi bi-people me-2"></i>Kelola Pengguna & Pemilik Lapangan
            </h1>
            <p class="text-white-50 mb-0 mt-1">Atur peran pengguna, aktivasi/blokir akun penyewa atau pemilik lapangan futsal.</p>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <!-- Filters panel -->
        <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
            <div class="card-body p-3">
                <form method="GET" class="row g-3 align-items-center">
                    <div class="col-md-4">
                        <div class="d-flex gap-2">
                            <a href="?role=semua&search=<?= urlencode($search) ?>" class="btn btn-sm flex-fill <?= $roleFilter == 'semua' ? 'btn-fkm' : 'btn-outline-secondary' ?>">Semua</a>
                            <a href="?role=user&search=<?= urlencode($search) ?>" class="btn btn-sm flex-fill <?= $roleFilter == 'user' ? 'btn-fkm' : 'btn-outline-secondary' ?>">Penyewa (User)</a>
                            <a href="?role=owner&search=<?= urlencode($search) ?>" class="btn btn-sm flex-fill <?= $roleFilter == 'owner' ? 'btn-fkm' : 'btn-outline-secondary' ?>">Pemilik (Owner)</a>
                            <a href="?role=admin&search=<?= urlencode($search) ?>" class="btn btn-sm flex-fill <?= $roleFilter == 'admin' ? 'btn-fkm' : 'btn-outline-secondary' ?>">Admin</a>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="input-group input-group-sm">
                            <input type="text" name="search" class="form-control" placeholder="Cari nama, email, nomor HP..." value="<?= htmlspecialchars($search) ?>">
                            <button type="submit" class="btn btn-fkm"><i class="bi bi-search"></i></button>
                        </div>
                    </div>
                    <div class="col-md-3 text-end">
                        <a href="?" class="btn btn-sm btn-outline-secondary w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Users Table -->
        <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
            <div class="card-body p-4">
                <?php if (empty($users)): ?>
                    <div class="text-center py-4 text-muted">
                        Tidak ada pengguna ditemukan.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>No. HP</th>
                                    <th>Peran (Role)</th>
                                    <th>Status</th>
                                    <th>Terdaftar</th>
                                    <th class="text-end">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= htmlspecialchars($u['name']) ?></div>
                                            <?php if ($u['id'] === $currentUserId): ?>
                                                <span class="badge bg-light-primary text-primary small">Akun Anda</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small"><?= htmlspecialchars($u['email']) ?></td>
                                        <td class="small text-secondary"><?= htmlspecialchars($u['phone'] ?? '-') ?></td>
                                        <td>
                                            <?php if ($u['id'] === $currentUserId): ?>
                                                <span class="badge bg-primary"><?= strtoupper($u['role']) ?></span>
                                            <?php else: ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="change_role">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <?php csrfField(); ?>
                                                    <select name="role" class="form-select form-select-xs bg-light" style="width:110px;font-size:0.8rem;padding:2px 5px;" onchange="this.form.submit()">
                                                        <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                                        <option value="owner" <?= $u['role'] === 'owner' ? 'selected' : '' ?>>Owner</option>
                                                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                    </select>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $u['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= ucfirst($u['status']) ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted"><?= date('d-m-Y', strtotime($u['created_at'])) ?></td>
                                        <td class="text-end">
                                            <?php if ($u['id'] !== $currentUserId): ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="action" value="toggle_status">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <?php csrfField(); ?>
                                                    <button type="submit" class="btn btn-xs btn-<?= $u['status'] === 'active' ? 'outline-danger' : 'outline-success' ?> py-1 px-2" style="font-size:0.75rem;">
                                                        <i class="bi bi-<?= $u['status'] === 'active' ? 'person-dash' : 'person-check' ?>"></i>
                                                        <?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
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
