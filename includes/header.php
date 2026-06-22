<?php
/**
 * FutsalKota Mataram - Header Template
 * Include di semua halaman
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="FutsalKota Mataram - Sistem booking lapangan futsal online area Mataram, Lombok. Cari lapangan, cek jadwal, booking, dan bayar tanpa ribet.">
    <meta name="keywords" content="futsal, mataram, booking, lapangan futsal, lombok, cakranegara, ampenan, selaparang">
    <meta name="author" content="FutsalKota Mataram">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' | FutsalKota Mataram' : 'FutsalKota Mataram - Booking Lapangan Futsal Area Mataram' ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    
    <?php if (isset($extraCSS)): ?>
        <?= $extraCSS ?>
    <?php endif; ?>
</head>
<body>
