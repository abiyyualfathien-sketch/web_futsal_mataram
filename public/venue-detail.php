<?php
/**
 * FutsalKota Mataram - Detail Venue
 */
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$venueId = (int)($_GET['id'] ?? 0);

if ($venueId <= 0) {
    http_response_code(404);
    $pageTitle = '404 - Tidak Ditemukan';
    include __DIR__ . '/../includes/header.php';
    include __DIR__ . '/../includes/navbar.php';
    echo '<div style="padding-top:100px;min-height:80vh;" class="d-flex align-items-center justify-content-center">
        <div class="text-center">
            <i class="bi bi-geo-alt" style="font-size:5rem;color:var(--gray-300);"></i>
            <h2 class="mt-3">Venue Tidak Ditemukan</h2>
            <p class="text-muted">Venue yang Anda cari tidak tersedia.</p>
            <a href="' . BASE_URL . '/public/venues.php" class="btn btn-fkm mt-2"><i class="bi bi-arrow-left me-2"></i>Kembali ke Daftar Venue</a>
        </div>
    </div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

// Get venue
$stmt = $pdo->prepare("SELECT v.*, u.name as owner_name FROM venues v JOIN users u ON u.id = v.owner_id WHERE v.id = ? AND v.status = 'active'");
$stmt->execute([$venueId]);
$venue = $stmt->fetch();

if (!$venue) {
    http_response_code(404);
    $pageTitle = '404 - Tidak Ditemukan';
    include __DIR__ . '/../includes/header.php';
    include __DIR__ . '/../includes/navbar.php';
    echo '<div style="padding-top:100px;min-height:80vh;" class="d-flex align-items-center justify-content-center">
        <div class="text-center">
            <i class="bi bi-geo-alt" style="font-size:5rem;color:var(--gray-300);"></i>
            <h2 class="mt-3">Venue Tidak Ditemukan</h2>
            <p class="text-muted">Venue yang Anda cari tidak tersedia atau sudah dihapus.</p>
            <a href="' . BASE_URL . '/public/venues.php" class="btn btn-fkm mt-2"><i class="bi bi-arrow-left me-2"></i>Kembali ke Daftar Venue</a>
        </div>
    </div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

// Get courts
$stmtCourts = $pdo->prepare("SELECT * FROM courts WHERE venue_id = ? AND status = 'active' ORDER BY court_name");
$stmtCourts->execute([$venueId]);
$courts = $stmtCourts->fetchAll();

$pageTitle = $venue['venue_name'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <!-- Venue Header -->
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:3rem 0;">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-3" style="font-size:0.85rem;">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php" style="color:rgba(255,255,255,0.6);">Beranda</a></li>
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/public/venues.php" style="color:rgba(255,255,255,0.6);">Venue</a></li>
                    <li class="breadcrumb-item active" style="color:var(--white);"><?= htmlspecialchars($venue['venue_name']) ?></li>
                </ol>
            </nav>
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:2rem;margin-bottom:0.5rem;">
                <?= htmlspecialchars($venue['venue_name']) ?>
            </h1>
            <p style="color:rgba(255,255,255,0.7);margin:0;">
                <i class="bi bi-pin-map me-1"></i> <?= htmlspecialchars($venue['address']) ?>
            </p>
        </div>
    </div>
    
    <div class="container py-4">
        <div class="row g-4">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- Venue Image -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);overflow:hidden;">
                    <?php if ($venue['image']): ?>
                        <img src="<?= BASE_URL ?>/uploads/venues/<?= htmlspecialchars($venue['image']) ?>" 
                             alt="<?= htmlspecialchars($venue['venue_name']) ?>"
                             style="width:100%;height:350px;object-fit:cover;">
                    <?php else: ?>
                        <div class="venue-img-placeholder" style="height:350px;font-size:5rem;">
                            <i class="bi bi-building"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Description -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h4 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-info-circle me-2" style="color:var(--primary);"></i>Tentang Venue
                        </h4>
                        <p class="mb-0" style="line-height:1.8;color:var(--gray-700);">
                            <?= nl2br(htmlspecialchars($venue['description'] ?? 'Deskripsi belum tersedia.')) ?>
                        </p>
                    </div>
                </div>
                
                <!-- Courts List -->
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <h4 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-door-open me-2" style="color:var(--primary);"></i>Daftar Lapangan
                        </h4>
                        
                        <?php if (empty($courts)): ?>
                            <div class="empty-state py-3">
                                <i class="bi bi-door-closed" style="font-size:2.5rem;opacity:0.3;"></i>
                                <p class="text-muted mt-2">Belum ada lapangan terdaftar.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-fkm">
                                    <thead>
                                        <tr>
                                            <th>Lapangan</th>
                                            <th>Jenis</th>
                                            <th>Harga/Jam</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($courts as $court): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-semibold"><?= htmlspecialchars($court['court_name']) ?></div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark"><?= htmlspecialchars($court['court_type']) ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold" style="color:var(--primary);"><?= formatRupiah($court['price_per_hour']) ?></span>
                                            </td>
                                            <td>
                                                <?php if (isLoggedIn()): ?>
                                                    <a href="<?= BASE_URL ?>/user/check-availability.php?venue_id=<?= $venue['id'] ?>&court_id=<?= $court['id'] ?>" 
                                                       class="btn btn-sm btn-fkm">
                                                        <i class="bi bi-calendar-check me-1"></i> Booking
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-sm btn-fkm-outline">
                                                        <i class="bi bi-box-arrow-in-right me-1"></i> Login untuk Booking
                                                    </a>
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
            
            <!-- Sidebar Info -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);position:sticky;top:100px;">
                    <div class="card-body p-4">
                        <h5 class="mb-3" style="font-family:var(--font-heading);font-weight:700;">
                            <i class="bi bi-clock me-2" style="color:var(--primary);"></i>Informasi Venue
                        </h5>
                        
                        <ul class="list-unstyled mb-0">
                            <li class="d-flex align-items-start gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--gray-100);">
                                <i class="bi bi-clock" style="color:var(--primary);font-size:1.2rem;margin-top:2px;"></i>
                                <div>
                                    <div class="fw-semibold small">Jam Operasional</div>
                                    <div style="color:var(--gray-700);">
                                        <?= formatTime($venue['opening_time']) ?> - <?= formatTime($venue['closing_time']) ?> WITA
                                    </div>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--gray-100);">
                                <i class="bi bi-geo-alt" style="color:var(--primary);font-size:1.2rem;margin-top:2px;"></i>
                                <div>
                                    <div class="fw-semibold small">Alamat</div>
                                    <div style="color:var(--gray-700);"><?= htmlspecialchars($venue['address']) ?></div>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--gray-100);">
                                <i class="bi bi-telephone" style="color:var(--primary);font-size:1.2rem;margin-top:2px;"></i>
                                <div>
                                    <div class="fw-semibold small">Kontak</div>
                                    <div style="color:var(--gray-700);"><?= htmlspecialchars($venue['phone'] ?? '-') ?></div>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--gray-100);">
                                <i class="bi bi-door-open" style="color:var(--primary);font-size:1.2rem;margin-top:2px;"></i>
                                <div>
                                    <div class="fw-semibold small">Jumlah Lapangan</div>
                                    <div style="color:var(--gray-700);"><?= count($courts) ?> lapangan aktif</div>
                                </div>
                            </li>
                            <li class="d-flex align-items-start gap-3">
                                <i class="bi bi-tag" style="color:var(--primary);font-size:1.2rem;margin-top:2px;"></i>
                                <div>
                                    <div class="fw-semibold small">Harga Mulai</div>
                                    <div style="color:var(--primary);font-weight:700;font-size:1.1rem;">
                                        <?php
                                        $minPrice = PHP_INT_MAX;
                                        foreach ($courts as $c) { if ($c['price_per_hour'] < $minPrice) $minPrice = $c['price_per_hour']; }
                                        echo $minPrice < PHP_INT_MAX ? formatRupiah($minPrice) . ' / jam' : '-';
                                        ?>
                                    </div>
                                </div>
                            </li>
                        </ul>
                        
                        <?php if (isLoggedIn() && !empty($courts)): ?>
                        <a href="<?= BASE_URL ?>/user/check-availability.php?venue_id=<?= $venue['id'] ?>" 
                           class="btn btn-fkm w-100 mt-4" style="padding:0.75rem;">
                            <i class="bi bi-calendar-check me-2"></i> Booking Sekarang
                        </a>
                        <?php elseif (!isLoggedIn() && !empty($courts)): ?>
                        <a href="<?= BASE_URL ?>/login.php" class="btn btn-fkm w-100 mt-4" style="padding:0.75rem;">
                            <i class="bi bi-box-arrow-in-right me-2"></i> Login untuk Booking
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
