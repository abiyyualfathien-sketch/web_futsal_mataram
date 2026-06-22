<?php
/**
 * FutsalKota Mataram - Tambah Venue (Admin)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['admin']);

// Fetch owners for selector
$owners = $pdo->query("SELECT id, name, email FROM users WHERE role = 'owner' AND status = 'active' ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $ownerId     = (int)($_POST['owner_id'] ?? 0);
        $venueName   = sanitize($_POST['venue_name']);
        $address     = sanitize($_POST['address']);
        $description = sanitize($_POST['description']);
        $phone       = sanitize($_POST['phone']);
        $openingTime = trim($_POST['opening_time']);
        $closingTime = trim($_POST['closing_time']);
        $status      = sanitize($_POST['status'] ?? 'active');
        
        $errors = [];
        if ($ownerId <= 0) $errors[] = "Pemilik venue wajib dipilih.";
        if (empty($venueName)) $errors[] = "Nama venue wajib diisi.";
        if (empty($address)) $errors[] = "Alamat venue wajib diisi.";
        if (empty($phone)) $errors[] = "Nomor telepon wajib diisi.";
        
        // Handle file upload
        $filename = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadImage($_FILES['image'], UPLOAD_VENUE, 'venue');
            if ($uploadResult['success']) {
                $filename = $uploadResult['filename'];
            } else {
                $errors[] = $uploadResult['message'];
            }
        }
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO venues (owner_id, venue_name, address, description, phone, opening_time, closing_time, image, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $ownerId, $venueName, $address, $description, $phone,
                    $openingTime, $closingTime, $filename, $status
                ]);
                
                setFlash('success', 'Venue baru berhasil ditambahkan.');
                redirect('/admin/venues.php');
            } catch (Exception $e) {
                if ($filename) {
                    deleteFile(UPLOAD_VENUE . $filename); // clean up image
                }
                error_log("Add venue admin error: " . $e->getMessage());
                setFlash('danger', 'Terjadi kesalahan sistem saat menyimpan data.');
            }
        } else {
            setFlash('danger', implode('<br>', $errors));
        }
    }
}

$pageTitle = 'Tambah Venue Baru (Admin)';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                    Tambah Venue Baru
                </h1>
                <a href="<?= BASE_URL ?>/admin/venues.php" class="btn btn-light btn-sm fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <form method="POST" enctype="multipart/form-data">
                            <?php csrfField(); ?>
                            
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Pilih Pemilik (Owner) <span class="text-danger">*</span></label>
                                    <select name="owner_id" class="form-select" required>
                                        <option value="">-- Pilih Pemilik (Role Owner) --</option>
                                        <?php foreach ($owners as $owner): ?>
                                            <option value="<?= $owner['id'] ?>"><?= htmlspecialchars($owner['name']) ?> (<?= htmlspecialchars($owner['email']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Nama Venue <span class="text-danger">*</span></label>
                                    <input type="text" name="venue_name" class="form-control" placeholder="Contoh: Arena Futsal Cakranegara" required>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Alamat Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="address" class="form-control" placeholder="Jl. Pejanggik No. 45, Mataram" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nomor Telepon / WA <span class="text-danger">*</span></label>
                                    <input type="text" name="phone" class="form-control" placeholder="Contoh: 081234567890" required>
                                </div>
                                
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Jam Buka <span class="text-danger">*</span></label>
                                    <input type="time" name="opening_time" class="form-control" value="08:00" required>
                                </div>
                                
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Jam Tutup <span class="text-danger">*</span></label>
                                    <input type="time" name="closing_time" class="form-control" value="23:00" required>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Deskripsi Fasilitas & Ketentuan</label>
                                    <textarea name="description" class="form-control" rows="4" placeholder="Fasilitas: Tribun penonton, musholla, kantin..."></textarea>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Foto Venue</label>
                                    <input type="file" name="image" class="form-control" accept="image/*">
                                    <small class="text-muted d-block mt-1">Maks 2MB, format JPG/PNG/WebP.</small>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="active">Aktif</option>
                                        <option value="inactive">Nonaktif</option>
                                    </select>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <button type="submit" class="btn btn-fkm py-2 px-4 fw-bold">
                                <i class="bi bi-plus-circle me-2"></i>Tambah Venue
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
