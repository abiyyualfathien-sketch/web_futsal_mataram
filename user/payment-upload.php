<?php
/**
 * FutsalKota Mataram - Payment Upload Redirect
 * Menyediakan fallback redirect ke halaman detail booking yang memiliki panel upload pembayaran terintegrasi.
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$bookingId = (int)($_GET['booking_id'] ?? $_GET['id'] ?? 0);

if ($bookingId <= 0) {
    setFlash('danger', 'Booking ID tidak valid.');
    redirect('/user/my-bookings.php');
}

redirect('/user/booking-detail.php?id=' . $bookingId);
