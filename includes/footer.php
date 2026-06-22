<?php
/**
 * FutsalKota Mataram - Footer Template
 */
?>

<!-- Footer -->
<footer class="footer-fkm">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="brand-icon" style="width:40px;height:40px;background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;font-size:1.2rem;">⚽</div>
                    <h5 class="mb-0" style="font-size:1.2rem;">FutsalKota Mataram</h5>
                </div>
                <p>Platform booking lapangan futsal online pertama di area Mataram, Lombok. Cari lapangan, cek jadwal kosong, booking, dan bayar — semua dalam satu tempat.</p>
                <div class="d-flex gap-3 mt-3">
                    <a href="#" class="text-white" style="font-size:1.3rem;"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="text-white" style="font-size:1.3rem;"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="text-white" style="font-size:1.3rem;"><i class="bi bi-whatsapp"></i></a>
                    <a href="#" class="text-white" style="font-size:1.3rem;"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>
            
            <div class="col-lg-2 col-md-6">
                <h5>Menu</h5>
                <ul class="footer-links">
                    <li><a href="<?= BASE_URL ?>/index.php">Beranda</a></li>
                    <li><a href="<?= BASE_URL ?>/public/venues.php">Cari Venue</a></li>
                    <li><a href="<?= BASE_URL ?>/login.php">Login</a></li>
                    <li><a href="<?= BASE_URL ?>/register.php">Daftar</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <h5>Area Layanan</h5>
                <ul class="footer-links">
                    <li><a href="#"><i class="bi bi-geo-alt me-1"></i> Mataram</a></li>
                    <li><a href="#"><i class="bi bi-geo-alt me-1"></i> Cakranegara</a></li>
                    <li><a href="#"><i class="bi bi-geo-alt me-1"></i> Ampenan</a></li>
                    <li><a href="#"><i class="bi bi-geo-alt me-1"></i> Selaparang</a></li>
                    <li><a href="#"><i class="bi bi-geo-alt me-1"></i> Sekarbela</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6">
                <h5>Kontak</h5>
                <ul class="footer-links">
                    <li><a href="mailto:info@futsalkota-mataram.com"><i class="bi bi-envelope me-2"></i>info@futsalkota-mataram.com</a></li>
                    <li><a href="tel:+6281234567890"><i class="bi bi-telephone me-2"></i>+62 812-3456-7890</a></li>
                    <li><a href="#"><i class="bi bi-pin-map me-2"></i>Mataram, Lombok, NTB</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p class="mb-0">&copy; <?= date('Y') ?> FutsalKota Mataram. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>

<?php if (isset($extraJS)): ?>
    <?= $extraJS ?>
<?php endif; ?>

</body>
</html>
