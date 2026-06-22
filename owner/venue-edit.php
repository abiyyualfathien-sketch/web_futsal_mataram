<?php
/**
 * FutsalKota Mataram - Edit Venue Details (Owner)
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['owner']);

$ownerId = currentUserId();
$venueId = (int)($_GET['id'] ?? 0);

if ($venueId <= 0) {
    setFlash('danger', 'ID Venue tidak valid.');
    redirect('/owner/my-venues.php');
}

// Fetch venue and verify ownership
$stmt = $pdo->prepare("SELECT * FROM venues WHERE id = ? AND owner_id = ?");
$stmt->execute([$venueId, $ownerId]);
$venue = $stmt->fetch();

if (!$venue) {
    setFlash('danger', 'Venue tidak ditemukan atau Anda tidak memiliki akses.');
    redirect('/owner/my-venues.php');
}

// Process update form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token keamanan tidak valid.');
    } else {
        $venueName   = sanitize($_POST['venue_name']);
        $address     = sanitize($_POST['address']);
        $description = sanitize($_POST['description']);
        $phone       = sanitize($_POST['phone']);
        $openingTime = trim($_POST['opening_time']);
        $closingTime = trim($_POST['closing_time']);
        
        $errors = [];
        if (empty($venueName)) $errors[] = "Nama venue wajib diisi.";
        if (empty($address)) $errors[] = "Alamat venue wajib diisi.";
        if (empty($phone)) $errors[] = "Nomor telepon wajib diisi.";
        
        // Handle image upload
        $imageUpdated = false;
        $newImage = $venue['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadImage($_FILES['image'], UPLOAD_VENUE, 'venue');
            if ($uploadResult['success']) {
                $newImage = $uploadResult['filename'];
                $imageUpdated = true;
            } else {
                $errors[] = $uploadResult['message'];
            }
        }
        
        if (empty($errors)) {
            try {
                $stmtUpdate = $pdo->prepare("
                    UPDATE venues 
                    SET venue_name = ?, address = ?, description = ?, phone = ?, 
                        opening_time = ?, closing_time = ?, image = ?
                    WHERE id = ? AND owner_id = ?
                ");
                $stmtUpdate->execute([
                    $venueName, $address, $description, $phone,
                    $openingTime, $closingTime, $newImage,
                    $venueId, $ownerId
                ]);
                
                // If new image was successfully uploaded, delete the old image file
                if ($imageUpdated && !empty($venue['image'])) {
                    deleteFile(UPLOAD_VENUE . $venue['image']);
                }
                
                setFlash('success', 'Detail venue berhasil diperbarui.');
                redirect('/owner/my-venues.php');
            } catch (Exception $e) {
                if ($imageUpdated) {
                    deleteFile(UPLOAD_VENUE . $newImage); // Clean up uploaded file
                }
                error_log("Update venue error: " . $e->getMessage());
                setFlash('danger', 'Terjadi kesalahan sistem saat menyimpan data.');
            }
        } else {
            setFlash('danger', implode('<br>', $errors));
        }
    }
    // Reload state if redirect doesn't trigger
    $stmt->execute([$venueId, $ownerId]);
    $venue = $stmt->fetch();
}

$pageTitle = 'Edit Venue - ' . $venue['venue_name'];
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;margin:0;">
                    Edit Venue: <?= htmlspecialchars($venue['venue_name']) ?>
                </h1>
                <a href="<?= BASE_URL ?>/owner/my-venues.php" class="btn btn-light btn-sm fw-semibold">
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
                                    <label class="form-label fw-semibold small">Nama Venue <span class="text-danger">*</span></label>
                                    <input type="text" name="venue_name" class="form-control" value="<?= htmlspecialchars($venue['venue_name']) ?>" required>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Alamat Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($venue['address']) ?>" required>
                                </div>
                                
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold small">Nomor Telepon / WA <span class="text-danger">*</span></label>
                                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($venue['phone']) ?>" required>
                                </div>
                                
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Jam Buka <span class="text-danger">*</span></label>
                                    <input type="time" name="opening_time" class="form-control" value="<?= htmlspecialchars($venue['opening_time']) ?>" required>
                                </div>
                                
                                <div class="col-md-3">
                                    <label class="form-label fw-semibold small">Jam Tutup <span class="text-danger">*</span></label>
                                    <input type="time" name="closing_time" class="form-control" value="<?= htmlspecialchars($venue['closing_time']) ?>" required>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Deskripsi Fasilitas & Ketentuan</label>
                                    <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($venue['description']) ?></textarea>
                                </div>
                                
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold small">Foto Venue</label>
                                    <?php if ($venue['image']): ?>
                                        <div class="mb-2 p-2 border rounded" style="max-width:200px;">
                                            <img src="<?= BASE_URL ?>/uploads/venues/<?= htmlspecialchars($venue['image']) ?>" alt="Venue Image" class="img-fluid rounded">
                                            <small class="text-muted d-block text-center mt-1">Foto Saat Ini</small>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="image" class="form-control" accept="image/*">
                                    <small class="text-muted d-block mt-1">Pilih file baru jika ingin mengganti foto. Maks 2MB, format JPG/PNG/WebP.</small>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <button type="submit" class="btn btn-fkm py-2 px-4 fw-bold">
                                <i class="bi bi-save me-2"></i>Simpan Perubahan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
