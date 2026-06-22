<?php
/**
 * FutsalKota Mataram - Invoice Cetak (A4)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

$bookingId = (int)($_GET['id'] ?? 0);

if ($bookingId <= 0) {
    die('ID Booking tidak valid.');
}

// Get booking details (accessible by user or owner or admin)
$stmt = $pdo->prepare("
    SELECT b.*, c.court_name, c.court_type, c.price_per_hour,
           v.venue_name, v.address as venue_address, v.phone as venue_phone,
           u.name as user_name, u.email as user_email, u.phone as user_phone,
           p.payment_method, p.payment_date, p.amount as paid_amount
    FROM bookings b
    JOIN courts c ON c.id = b.court_id
    JOIN venues v ON v.id = b.venue_id
    JOIN users u ON u.id = b.user_id
    LEFT JOIN payments p ON p.booking_id = b.id AND p.status = 'confirmed'
    WHERE b.id = ?
");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch();

if (!$booking) {
    die('Booking tidak ditemukan.');
}

// Security check: Only the booked user, the owner of the venue, or the admin can view the invoice
$currentRole = currentUserRole();
$currentId = currentUserId();

if ($currentRole === 'user' && $booking['user_id'] != $currentId) {
    die('Akses ditolak.');
}

if ($currentRole === 'owner') {
    // Check if this owner owns the venue
    $stmtOwnerCheck = $pdo->prepare("SELECT owner_id FROM venues WHERE id = ?");
    $stmtOwnerCheck->execute([$booking['venue_id']]);
    $ownerId = $stmtOwnerCheck->fetchColumn();
    if ($ownerId != $currentId) {
        die('Akses ditolak.');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - <?= htmlspecialchars($booking['booking_code']) ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            padding: 20px;
        }
        .invoice-card {
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 20px auto;
            padding: 40px;
            border: 1px solid #eaeaea;
        }
        .invoice-header {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .brand-logo {
            font-size: 24px;
            font-weight: 800;
            color: #1B8C3D;
            text-decoration: none;
        }
        .brand-logo span {
            color: #0D1B3E;
        }
        .invoice-title {
            font-size: 28px;
            font-weight: 800;
            color: #0D1B3E;
        }
        .meta-label {
            color: #888;
            font-size: 13px;
            text-transform: uppercase;
            font-weight: 600;
        }
        .meta-val {
            font-weight: 700;
            color: #333;
        }
        .badge-unpaid {
            background-color: #fce8e6;
            color: #d93025;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge-waiting {
            background-color: #fef7e0;
            color: #b06000;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge-paid {
            background-color: #e6f4ea;
            color: #137333;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge-cancelled {
            background-color: #f1f3f4;
            color: #5f6368;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }
        .badge-completed {
            background-color: #e8f0fe;
            color: #1a73e8;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
        }
        .table-invoice th {
            background-color: #f8f9fa;
            color: #555;
            font-size: 13px;
            text-transform: uppercase;
            font-weight: 600;
            padding: 12px;
        }
        .table-invoice td {
            padding: 15px 12px;
            border-bottom: 1px solid #eee;
        }
        .total-section {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        .no-print-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background-color: #1B8C3D;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(27, 140, 61, 0.2);
            transition: all 0.2s;
            text-decoration: none;
        }
        .no-print-btn:hover {
            background-color: #146c2e;
            color: white;
        }
        @media print {
            body {
                background-color: #fff;
                padding: 0;
            }
            .invoice-card {
                box-shadow: none;
                border: none;
                padding: 0;
                margin: 0;
                max-width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print text-center mb-4">
        <button onclick="window.print()" class="no-print-btn">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-printer-fill" viewBox="0 0 16 16">
                <path d="M5 1a2 2 0 0 0-2 2v2H2a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h1v1a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2v-1h1a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2H5zm4 0v2H7V1h2zm2 5v2H5V6h6zm-7 .5a.5.5 0 1 1-1 0 .5.5 0 0 1 1 0z"/>
            </svg>
            Cetak Invoice
        </button>
        <?php if ($currentRole === 'user'): ?>
            <a href="<?= BASE_URL ?>/user/booking-detail.php?id=<?= $booking['id'] ?>" class="btn btn-outline-secondary ms-2" style="border-radius:8px;padding:9px 20px;font-weight:700;">
                Kembali ke Detail
            </a>
        <?php endif; ?>
    </div>

    <div class="invoice-card">
        <!-- Header -->
        <div class="invoice-header">
            <div class="row align-items-center">
                <div class="col-sm-6 text-center text-sm-start mb-3 mb-sm-0">
                    <a href="#" class="brand-logo">⚽ Futsal<span>Kota</span></a>
                    <p class="text-muted small mb-0 mt-1">Platform Booking Lapangan Futsal Mataram</p>
                </div>
                <div class="col-sm-6 text-center text-sm-end">
                    <h2 class="invoice-title mb-0">INVOICE</h2>
                    <span class="mt-2 d-inline-block">
                        <?php
                        if ($booking['booking_status'] === 'cancelled') {
                            echo '<span class="badge-cancelled">DIBATALKAN</span>';
                        } elseif ($booking['booking_status'] === 'completed') {
                            echo '<span class="badge-completed">SELESAI</span>';
                        } else {
                            if ($booking['payment_status'] === 'unpaid') {
                                echo '<span class="badge-unpaid">BELUM BAYAR</span>';
                            } elseif ($booking['payment_status'] === 'waiting_confirmation') {
                                echo '<span class="badge-waiting">MENUNGGU VERIFIKASI</span>';
                            } elseif ($booking['payment_status'] === 'paid') {
                                echo '<span class="badge-paid">LUNAS</span>';
                            }
                        }
                        ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Meta info -->
        <div class="row mb-5 text-center text-sm-start">
            <div class="col-sm-4 mb-3 mb-sm-0">
                <div class="meta-label">Kode Booking</div>
                <div class="meta-val fs-5" style="color: #1B8C3D;"><?= htmlspecialchars($booking['booking_code']) ?></div>
            </div>
            <div class="col-sm-4 mb-3 mb-sm-0">
                <div class="meta-label">Tanggal Invoice</div>
                <div class="meta-val"><?= date('d F Y', strtotime($booking['created_at'])) ?></div>
            </div>
            <div class="col-sm-4">
                <div class="meta-label">Metode Pembayaran</div>
                <div class="meta-val"><?= $booking['payment_method'] ? htmlspecialchars($booking['payment_method']) : 'Transfer Bank' ?></div>
            </div>
        </div>

        <!-- Info Penyewa vs Venue -->
        <div class="row g-4 mb-5">
            <div class="col-sm-6">
                <h6 class="fw-bold border-bottom pb-2 text-dark">DIPESAN OLEH:</h6>
                <div class="fw-semibold text-dark fs-6"><?= htmlspecialchars($booking['user_name']) ?></div>
                <div class="text-secondary small mt-1"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($booking['user_email']) ?></div>
                <div class="text-secondary small"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($booking['user_phone'] ?? '-') ?></div>
            </div>
            <div class="col-sm-6">
                <h6 class="fw-bold border-bottom pb-2 text-dark">VENUE:</h6>
                <div class="fw-semibold text-dark fs-6"><?= htmlspecialchars($booking['venue_name']) ?></div>
                <div class="text-secondary small mt-1"><?= htmlspecialchars($booking['venue_address']) ?></div>
                <div class="text-secondary small"><i class="bi bi-telephone me-1"></i><?= htmlspecialchars($booking['venue_phone']) ?></div>
            </div>
        </div>

        <!-- Invoice Items Table -->
        <div class="table-responsive">
            <table class="table table-invoice">
                <thead>
                    <tr>
                        <th>Deskripsi</th>
                        <th class="text-center">Tanggal</th>
                        <th class="text-center">Waktu</th>
                        <th class="text-center">Durasi</th>
                        <th class="text-end">Tarif/Jam</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark"><?= htmlspecialchars($booking['court_name']) ?></div>
                            <div class="text-muted small">Tipe: <?= htmlspecialchars($booking['court_type']) ?></div>
                        </td>
                        <td class="text-center">
                            <?= date('d M Y', strtotime($booking['booking_date'])) ?>
                        </td>
                        <td class="text-center">
                            <?= date('H:i', strtotime($booking['start_time'])) ?> - <?= date('H:i', strtotime($booking['end_time'])) ?>
                        </td>
                        <td class="text-center"><?= $booking['duration'] ?> Jam</td>
                        <td class="text-end">Rp <?= number_format($booking['price_per_hour'], 0, ',', '.') ?></td>
                        <td class="text-end fw-semibold">Rp <?= number_format($booking['total_price'], 0, ',', '.') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Total Breakdown -->
        <div class="row justify-content-end mt-4">
            <div class="col-md-5">
                <div class="total-section">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-semibold">Rp <?= number_format($booking['total_price'], 0, ',', '.') ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Pajak (0%)</span>
                        <span class="fw-semibold">Rp 0</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold text-dark">Total Bayar</span>
                        <span class="fw-bold fs-5 text-success">Rp <?= number_format($booking['total_price'], 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Note -->
        <div class="text-center mt-5 pt-4 border-top text-muted small">
            <p class="mb-1">Terima kasih atas kepercayaan Anda memesan lapangan melalui FutsalKota Mataram.</p>
            <p class="mb-0 fw-semibold">Harap datang 10-15 menit sebelum jam jadwal Anda dimulai.</p>
        </div>
    </div>

</body>
</html>
