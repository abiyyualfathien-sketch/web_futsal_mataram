<?php
/**
 * FutsalKota Mataram - Notifikasi Owner
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['owner']);

$ownerId = currentUserId();

// Handle mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $stmtMark = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmtMark->execute([$ownerId]);
        setFlash('success', 'Semua notifikasi ditandai sebagai dibaca.');
        redirect('/owner/notifications.php');
    }
}

// Get notifications list
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$ownerId]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifikasi Owner';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                        <i class="bi bi-bell me-2"></i>Notifikasi Owner
                    </h1>
                    <p class="text-white-50 mb-0 mt-1">Dapatkan pemberitahuan realtime tentang pesanan masuk, pembatalan, dan pembayaran pelanggan.</p>
                </div>
                <?php if (count($notifications) > 0): ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="mark_read">
                        <?php csrfField(); ?>
                        <button type="submit" class="btn btn-outline-light btn-sm fw-semibold">
                            <i class="bi bi-check2-all me-1"></i>Tandai Semua Dibaca
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if (empty($notifications)): ?>
                    <div class="card border-0 shadow-sm py-5 text-center" style="border-radius:var(--radius-lg);">
                        <div class="card-body">
                            <div class="text-muted mb-3" style="font-size:3rem;"><i class="bi bi-bell-slash"></i></div>
                            <h5 class="fw-bold">Tidak Ada Notifikasi</h5>
                            <p class="text-secondary small">Kotak masuk notifikasi Anda saat ini kosong.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                        <div class="list-group list-group-flush" style="border-radius:var(--radius-lg); overflow:hidden;">
                            <?php foreach ($notifications as $notif): ?>
                                <div class="list-group-item p-4 <?= $notif['is_read'] ? '' : 'bg-light-primary border-start border-primary border-4' ?>" style="transition:background-color 0.2s;">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
                                            <?php if (!$notif['is_read']): ?>
                                                <span class="p-1 me-2 bg-primary rounded-circle d-inline-block" style="width:8px;height:8px;"></span>
                                            <?php endif; ?>
                                            <?= htmlspecialchars($notif['title']) ?>
                                        </h6>
                                        <small class="text-muted" style="font-size:0.75rem;"><?= timeAgo($notif['created_at']) ?></small>
                                    </div>
                                    <p class="text-secondary mb-0 small mt-1"><?= htmlspecialchars($notif['message']) ?></p>
                                    <small class="text-muted d-block mt-2" style="font-size:0.7rem;"><i class="bi bi-clock me-1"></i><?= formatDateTime($notif['created_at']) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
