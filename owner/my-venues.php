<?php
/**
 * FutsalKota Mataram - Kelola Venue Owner
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['owner']);

$ownerId = currentUserId();

// Get owner venues
$stmt = $pdo->prepare("
    SELECT v.*, 
           COUNT(c.id) as court_count
    FROM venues v
    LEFT JOIN courts c ON c.venue_id = v.id
    WHERE v.owner_id = ?
    GROUP BY v.id
    ORDER BY v.created_at DESC
");
$stmt->execute([$ownerId]);
$venues = $stmt->fetchAll();

$pageTitle = 'Venue Saya';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                <i class="bi bi-building me-2"></i>Kelola Venue Saya
            </h1>
            <p class="text-white-50 mb-0 mt-1">Daftar venue futsal yang Anda kelola. Edit detail venue atau kelola lapangan di dalamnya.</p>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <?php if (empty($venues)): ?>
            <div class="card border-0 shadow-sm py-5 text-center" style="border-radius:var(--radius-lg);">
                <div class="card-body">
                    <div class="text-muted mb-3" style="font-size:3rem;"><i class="bi bi-building-exclamation"></i></div>
                    <h5 class="fw-bold">Belum Ada Venue Terdaftar</h5>
                    <p class="text-secondary small">Hubungi Administrator FutsalKota untuk mendaftarkan venue futsal Anda.</p>
                    <a href="https://wa.me/6281234567890" target="_blank" class="btn btn-fkm btn-sm mt-2">
                        <i class="bi bi-whatsapp me-1"></i>Hubungi Admin
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($venues as $venue): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card border-0 shadow-sm venue-card h-100" style="border-radius:var(--radius-lg); overflow:hidden;">
                            <div class="venue-img position-relative" style="height:200px;">
                                <?php if ($venue['image']): ?>
                                    <img src="<?= BASE_URL ?>/uploads/venues/<?= htmlspecialchars($venue['image']) ?>" 
                                         alt="<?= htmlspecialchars($venue['venue_name']) ?>" 
                                         class="w-100 h-100" style="object-fit:cover;">
                                <?php else: ?>
                                    <div class="w-100 h-100 bg-light text-muted d-flex align-items-center justify-content-center">
                                        <i class="bi bi-building fs-1"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="badge bg-<?= $venue['status'] === 'active' ? 'success' : 'danger' ?> position-absolute top-3 start-3">
                                    <?= strtoupper($venue['status']) ?>
                                </span>
                            </div>
                            
                            <div class="card-body p-4 d-flex flex-column">
                                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($venue['venue_name']) ?></h5>
                                <p class="text-muted small mb-3"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($venue['address']) ?></p>
                                
                                <div class="mb-4 small text-secondary bg-light p-3 rounded">
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <i class="bi bi-door-open me-1"></i> <strong><?= $venue['court_count'] ?></strong> Lapangan
                                        </div>
                                        <div class="col-6">
                                            <i class="bi bi-clock me-1"></i> <?= formatTime($venue['opening_time']) ?> - <?= formatTime($venue['closing_time']) ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-auto d-flex gap-2">
                                    <a href="<?= BASE_URL ?>/owner/venue-edit.php?id=<?= $venue['id'] ?>" class="btn btn-sm btn-outline-secondary flex-fill fw-semibold">
                                        <i class="bi bi-pencil me-1"></i>Edit Venue
                                    </a>
                                    <a href="<?= BASE_URL ?>/owner/courts.php?venue_id=<?= $venue['id'] ?>" class="btn btn-sm btn-fkm flex-fill fw-semibold">
                                        <i class="bi bi-grid me-1"></i>Kelola Lapangan
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
