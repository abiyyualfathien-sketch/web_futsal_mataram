<?php
/**
 * FutsalKota Mataram - Landing Page
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// Ambil venue populer dari database
$stmtVenues = $pdo->query("
    SELECT v.*, 
           MIN(c.price_per_hour) as min_price,
           COUNT(c.id) as court_count
    FROM venues v
    LEFT JOIN courts c ON c.venue_id = v.id AND c.status = 'active'
    WHERE v.status = 'active'
    GROUP BY v.id
    ORDER BY v.created_at DESC
    LIMIT 6
");
$venues = $stmtVenues->fetchAll();

// Statistik
$totalVenues = $pdo->query("SELECT COUNT(*) FROM venues WHERE status = 'active'")->fetchColumn();
$totalCourts = $pdo->query("SELECT COUNT(*) FROM courts WHERE status = 'active'")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'completed'")->fetchColumn();

$pageTitle = 'Beranda';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 hero-content">
                <span class="section-badge mb-3">⚽ Platform Booking Futsal #1 di Mataram</span>
                <h1>
                    Booking Lapangan Futsal Area Mataram 
                    <span class="text-gradient">Lebih Mudah</span>
                </h1>
                <p class="hero-subtitle">
                    Cari lapangan, cek jadwal kosong, booking, dan bayar — semua tanpa ribet. 
                    Tersedia venue futsal terbaik di Mataram, Cakranegara, Ampenan, dan sekitarnya.
                </p>
                <div class="hero-buttons d-flex gap-3 flex-wrap">
                    <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-hero-primary">
                        <i class="bi bi-search me-2"></i> Cari Lapangan
                    </a>
                    <?php if (!isLoggedIn()): ?>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-hero-outline">
                        <i class="bi bi-person-plus me-2"></i> Daftar Gratis
                    </a>
                    <?php else: ?>
                    <a href="<?= BASE_URL ?>/user/dashboard.php" class="btn btn-hero-outline">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                    <?php endif; ?>
                </div>
                
                <div class="hero-stats">
                    <div class="hero-stat">
                        <h3><?= $totalVenues ?>+</h3>
                        <p>Venue Futsal</p>
                    </div>
                    <div class="hero-stat">
                        <h3><?= $totalCourts ?>+</h3>
                        <p>Lapangan</p>
                    </div>
                    <div class="hero-stat">
                        <h3><?= $totalBookings ?>+</h3>
                        <p>Booking Selesai</p>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6 hero-image d-none d-lg-block">
                <div class="hero-card p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <div style="width:50px;height:50px;background:linear-gradient(135deg,var(--primary),var(--accent));border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">⚽</div>
                        <div>
                            <h5 class="mb-0 text-white" style="font-size:1rem;">Booking Cepat</h5>
                            <small class="text-white-50">Pilih venue & jam favorit</small>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between text-white-50 small mb-1">
                            <span>Venue</span>
                        </div>
                        <div class="p-2 rounded" style="background:rgba(255,255,255,0.1);">
                            <span class="text-white">Arena Futsal Cakranegara</span>
                        </div>
                    </div>
                    
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="text-white-50 small mb-1">Tanggal</div>
                            <div class="p-2 rounded text-white" style="background:rgba(255,255,255,0.1);">
                                <i class="bi bi-calendar3 me-1"></i> <?= date('d M Y') ?>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-white-50 small mb-1">Jam</div>
                            <div class="p-2 rounded text-white" style="background:rgba(255,255,255,0.1);">
                                <i class="bi bi-clock me-1"></i> 19:00 - 21:00
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-center p-3 rounded" style="background:rgba(27,140,61,0.3);">
                        <div>
                            <div class="text-white-50 small">Total</div>
                            <div class="text-white fw-bold fs-5">Rp 200.000</div>
                        </div>
                        <div class="badge bg-success p-2"><i class="bi bi-check-circle me-1"></i> Tersedia</div>
                    </div>
                </div>
                
                <!-- Floating Cards -->
                <div class="hero-floating-card card-1">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill text-success"></i>
                        <div>
                            <div class="fw-bold" style="font-size:0.8rem;">Booking Confirmed!</div>
                            <div class="text-muted" style="font-size:0.7rem;">2 menit lalu</div>
                        </div>
                    </div>
                </div>
                
                <div class="hero-floating-card card-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-star-fill text-warning"></i>
                        <div>
                            <div class="fw-bold" style="font-size:0.8rem;">Rating 4.9/5</div>
                            <div class="text-muted" style="font-size:0.7rem;">⭐⭐⭐⭐⭐</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="section" id="fitur">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge">Fitur Unggulan</span>
            <h2 class="section-title">Kenapa Booking di FutsalKota?</h2>
            <p class="section-subtitle">Semua yang kamu butuhkan untuk booking lapangan futsal dalam satu platform</p>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-calendar-check"></i></div>
                    <h5>Cek Jadwal Real-time</h5>
                    <p>Lihat jadwal lapangan yang tersedia secara langsung. Tidak perlu telepon atau datang ke lokasi.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-phone"></i></div>
                    <h5>Booking Online</h5>
                    <p>Booking dari mana saja lewat HP atau laptop. Proses cepat dan mudah, tanpa antri.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-upload"></i></div>
                    <h5>Upload Bukti Bayar</h5>
                    <p>Upload bukti pembayaran langsung dari website. Konfirmasi cepat dari admin atau pemilik venue.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-geo-alt"></i></div>
                    <h5>Venue Area Mataram</h5>
                    <p>Temukan venue futsal terbaik di Mataram, Cakranegara, Ampenan, Selaparang, dan Sekarbela.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-clock-history"></i></div>
                    <h5>Riwayat Booking</h5>
                    <p>Lihat semua riwayat booking kamu. Invoice otomatis tersedia untuk setiap transaksi.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="feature-card">
                    <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                    <h5>Aman & Terpercaya</h5>
                    <p>Sistem keamanan terjamin. Data terenkripsi dan pembayaran diverifikasi oleh admin.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Popular Venues Section -->
<section class="section" style="background:var(--white);" id="venue">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge">Venue Populer</span>
            <h2 class="section-title">Lapangan Futsal Terbaik di Mataram</h2>
            <p class="section-subtitle">Pilih venue futsal favorit kamu dan booking sekarang</p>
        </div>
        
        <div class="row g-4">
            <?php if (empty($venues)): ?>
                <div class="col-12">
                    <div class="empty-state">
                        <div class="empty-icon"><i class="bi bi-geo-alt"></i></div>
                        <h5>Belum Ada Venue</h5>
                        <p>Venue futsal akan segera tersedia. Stay tuned!</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($venues as $venue): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="venue-card">
                        <div class="venue-img">
                            <?php if ($venue['image']): ?>
                                <img src="<?= BASE_URL ?>/uploads/venues/<?= htmlspecialchars($venue['image']) ?>" alt="<?= htmlspecialchars($venue['venue_name']) ?>">
                            <?php else: ?>
                                <div class="venue-img-placeholder">
                                    <i class="bi bi-building"></i>
                                </div>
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
                                <?= $venue['min_price'] ? formatRupiah($venue['min_price']) : 'Hubungi' ?>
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
        
        <?php if (count($venues) > 0): ?>
        <div class="text-center mt-4">
            <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-fkm-outline btn-lg">
                <i class="bi bi-grid me-2"></i> Lihat Semua Venue
            </a>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- How To Book Section -->
<section class="section" id="cara-booking">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-badge">Cara Booking</span>
            <h2 class="section-title">Booking Lapangan dalam 5 Langkah</h2>
            <p class="section-subtitle">Proses booking yang mudah dan cepat</p>
        </div>
        
        <div class="row g-4">
            <div class="col-lg col-md-4 col-6">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <h5>Pilih Venue</h5>
                    <p>Cari dan pilih venue futsal favorit kamu</p>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="step-card">
                    <div class="step-number">2</div>
                    <h5>Pilih Jadwal</h5>
                    <p>Pilih tanggal dan jam yang tersedia</p>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="step-card">
                    <div class="step-number">3</div>
                    <h5>Booking</h5>
                    <p>Konfirmasi booking dan dapatkan kode</p>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="step-card">
                    <div class="step-number">4</div>
                    <h5>Bayar</h5>
                    <p>Transfer dan upload bukti pembayaran</p>
                </div>
            </div>
            <div class="col-lg col-md-4 col-6">
                <div class="step-card">
                    <div class="step-number">5</div>
                    <h5>Main! ⚽</h5>
                    <p>Tunggu konfirmasi dan datang bermain</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="section" style="background:linear-gradient(135deg, var(--secondary), var(--primary-dark));padding:4rem 0;">
    <div class="container text-center">
        <h2 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:2rem;margin-bottom:1rem;">
            Siap Bermain Futsal?
        </h2>
        <p style="color:rgba(255,255,255,0.7);font-size:1.1rem;max-width:500px;margin:0 auto 2rem;">
            Daftar sekarang dan nikmati kemudahan booking lapangan futsal di Mataram.
        </p>
        <div class="d-flex gap-3 justify-content-center flex-wrap">
            <a href="<?= BASE_URL ?>/public/venues.php" class="btn btn-hero-primary btn-lg">
                <i class="bi bi-search me-2"></i> Cari Lapangan
            </a>
            <?php if (!isLoggedIn()): ?>
            <a href="<?= BASE_URL ?>/register.php" class="btn btn-hero-outline btn-lg">
                <i class="bi bi-person-plus me-2"></i> Daftar Gratis
            </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
