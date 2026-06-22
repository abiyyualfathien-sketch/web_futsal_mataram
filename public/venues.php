<?php
/**
 * FutsalKota Mataram - Cari Venue
 */
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Search & filter
$search = trim($_GET['search'] ?? '');
$area   = trim($_GET['area'] ?? '');
$sort   = trim($_GET['sort'] ?? 'newest');

$where = ["v.status = 'active'"];
$params = [];

if ($search !== '') {
    $where[] = "(v.venue_name LIKE ? OR v.address LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($area !== '') {
    $where[] = "v.address LIKE ?";
    $params[] = "%$area%";
}

$orderBy = match($sort) {
    'price_low'  => 'min_price ASC',
    'price_high' => 'min_price DESC',
    'name'       => 'v.venue_name ASC',
    default      => 'v.created_at DESC'
};

$whereSQL = implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT v.*, 
           MIN(c.price_per_hour) as min_price,
           MAX(c.price_per_hour) as max_price,
           COUNT(c.id) as court_count
    FROM venues v
    LEFT JOIN courts c ON c.venue_id = v.id AND c.status = 'active'
    WHERE $whereSQL
    GROUP BY v.id
    ORDER BY $orderBy
");
$stmt->execute($params);
$venues = $stmt->fetchAll();

$pageTitle = 'Cari Venue Futsal';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <!-- Page Header -->
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:3rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:2rem;margin-bottom:0.5rem;">
                <i class="bi bi-geo-alt me-2"></i>Cari Venue Futsal
            </h1>
            <p style="color:rgba(255,255,255,0.7);margin:0;">Temukan lapangan futsal terbaik di area Mataram</p>
        </div>
    </div>
    
    <!-- Search & Filter -->
    <div class="container py-4">
        <div class="card border-0 shadow-sm mb-4" style="border-radius:var(--radius-lg);">
            <div class="card-body p-3">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-lg-4 col-md-6">
                        <label class="form-label fw-semibold small"><i class="bi bi-search me-1"></i> Cari Venue</label>
                        <input type="text" name="search" class="form-control" placeholder="Nama venue atau alamat..." 
                               value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold small"><i class="bi bi-pin-map me-1"></i> Area</label>
                        <select name="area" class="form-select">
                            <option value="">Semua Area</option>
                            <option value="Cakranegara" <?= $area === 'Cakranegara' ? 'selected' : '' ?>>Cakranegara</option>
                            <option value="Ampenan" <?= $area === 'Ampenan' ? 'selected' : '' ?>>Ampenan</option>
                            <option value="Mataram" <?= $area === 'Mataram' ? 'selected' : '' ?>>Mataram</option>
                            <option value="Selaparang" <?= $area === 'Selaparang' ? 'selected' : '' ?>>Selaparang</option>
                            <option value="Sekarbela" <?= $area === 'Sekarbela' ? 'selected' : '' ?>>Sekarbela</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label fw-semibold small"><i class="bi bi-sort-down me-1"></i> Urutkan</label>
                        <select name="sort" class="form-select">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Harga Terendah</option>
                            <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Harga Tertinggi</option>
                            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nama A-Z</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <button type="submit" class="btn btn-fkm w-100">
                            <i class="bi bi-search me-1"></i> Cari
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Results -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="text-muted mb-0"><?= count($venues) ?> venue ditemukan</p>
            <?php if ($search || $area): ?>
                <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x me-1"></i> Reset Filter
                </a>
            <?php endif; ?>
        </div>
        
        <div class="row g-4">
            <?php if (empty($venues)): ?>
                <div class="col-12">
                    <div class="empty-state">
                        <div class="empty-icon"><i class="bi bi-search"></i></div>
                        <h5>Venue Tidak Ditemukan</h5>
                        <p>Coba ubah kata kunci pencarian atau filter area.</p>
                        <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-fkm-outline mt-3">Lihat Semua Venue</a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($venues as $venue): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="venue-card">
                        <div class="venue-img">
                            <?php if ($venue['image']): ?>
                                <img src="<?= BASE_URL ?>/uploads/venues/<?= htmlspecialchars($venue['image']) ?>" 
                                     alt="<?= htmlspecialchars($venue['venue_name']) ?>">
                            <?php else: ?>
                                <div class="venue-img-placeholder"><i class="bi bi-building"></i></div>
                            <?php endif; ?>
                            <span class="venue-badge"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($venue['city']) ?></span>
                        </div>
                        <div class="venue-body">
                            <h5 class="venue-name"><?= htmlspecialchars($venue['venue_name']) ?></h5>
                            <p class="venue-location">
                                <i class="bi bi-pin-map"></i>
                                <?= htmlspecialchars($venue['address']) ?>
                            </p>
                            <div class="venue-info">
                                <span><i class="bi bi-door-open"></i> <?= $venue['court_count'] ?> Lapangan</span>
                                <span><i class="bi bi-clock"></i> <?= formatTime($venue['opening_time']) ?> - <?= formatTime($venue['closing_time']) ?></span>
                            </div>
                            <div class="venue-price">
                                <?= $venue['min_price'] ? formatRupiah($venue['min_price']) : '-' ?>
                                <small>/ jam</small>
                            </div>
                            <a href="<?= BASE_URL ?>/public/venue-detail.php?id=<?= $venue['id'] ?>" class="btn btn-venue">
                                <i class="bi bi-arrow-right me-1"></i> Lihat Detail
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
