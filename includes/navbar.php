<?php
/**
 * FutsalKota Mataram - Navbar Template
 */
$currentPage = basename($_SERVER['PHP_SELF']);
$notifCount = 0;
if (isLoggedIn() && isset($pdo)) {
    $notifCount = getUnreadNotificationCount($pdo, currentUserId());
}
?>
<nav class="navbar navbar-expand-lg navbar-fkm fixed-top" id="mainNavbar">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/index.php">
            <span class="brand-icon">⚽</span>
            FutsalKota
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <i class="bi bi-list text-white" style="font-size:1.5rem;"></i>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-house me-1"></i> Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'venues.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/public/venues.php">
                        <i class="bi bi-geo-alt me-1"></i> Cari Venue
                    </a>
                </li>
                <?php if (isLoggedIn() && currentUserRole() === 'user'): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'my-bookings.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/user/my-bookings.php">
                        <i class="bi bi-calendar-check me-1"></i> Booking Saya
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            
            <div class="d-flex align-items-center gap-2">
                <?php if (isLoggedIn()): ?>
                    <!-- Notification Bell -->
                    <a href="<?= BASE_URL ?>/<?= currentUserRole() ?>/notifications.php" class="nav-link notification-badge position-relative" title="Notifikasi">
                        <i class="bi bi-bell text-white" style="font-size:1.2rem;"></i>
                        <?php if ($notifCount > 0): ?>
                            <span class="badge"><?= $notifCount > 99 ? '99+' : $notifCount ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <!-- User Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-login dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1"></i>
                            <?= htmlspecialchars($_SESSION['user_name']) ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text text-muted small"><?= ucfirst(currentUserRole()) ?></span></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (currentUserRole() === 'admin'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</a></li>
                            <?php elseif (currentUserRole() === 'owner'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/owner/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard Owner</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/user/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/user/my-bookings.php"><i class="bi bi-calendar-check me-2"></i>Booking Saya</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Login
                    </a>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-register">
                        <i class="bi bi-person-plus me-1"></i> Daftar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
