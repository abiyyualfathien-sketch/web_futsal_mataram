<?php
/**
 * FutsalKota Mataram - Authentication Guard
 * Include file ini di awal halaman yang perlu proteksi
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Wajib login - redirect ke login jika belum
 */
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan login terlebih dahulu.');
        redirect('/login.php');
    }
}

/**
 * Wajib role tertentu
 */
function requireRole($roles) {
    requireLogin();
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    if (!in_array(currentUserRole(), $roles)) {
        http_response_code(403);
        echo '<!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>403 - Akses Ditolak | FutsalKota Mataram</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
        </head>
        <body class="d-flex align-items-center justify-content-center" style="min-height:100vh;background:linear-gradient(135deg,#0D1B3E,#1B8C3D);">
            <div class="text-center text-white">
                <i class="bi bi-shield-lock" style="font-size:5rem;"></i>
                <h1 class="mt-3">403 - Akses Ditolak</h1>
                <p class="lead">Anda tidak memiliki izin untuk mengakses halaman ini.</p>
                <a href="' . BASE_URL . '/index.php" class="btn btn-light btn-lg mt-3"><i class="bi bi-house me-2"></i>Kembali ke Beranda</a>
            </div>
        </body>
        </html>';
        exit;
    }
}

/**
 * Redirect user berdasarkan role setelah login
 */
function redirectByRole($role) {
    switch ($role) {
        case 'admin':
            redirect('/admin/dashboard.php');
            break;
        case 'owner':
            redirect('/owner/dashboard.php');
            break;
        case 'user':
            redirect('/user/dashboard.php');
            break;
        default:
            redirect('/index.php');
    }
}

/**
 * Jika sudah login, redirect ke dashboard
 */
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        redirectByRole(currentUserRole());
    }
}
