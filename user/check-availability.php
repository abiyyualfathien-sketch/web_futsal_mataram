<?php
/**
 * FutsalKota Mataram - Cek Ketersediaan Jadwal
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireRole(['user']);

$venueId = (int)($_GET['venue_id'] ?? 0);
$courtId = (int)($_GET['court_id'] ?? 0);

// Get venues for dropdown
$venues = $pdo->query("SELECT id, venue_name FROM venues WHERE status = 'active' ORDER BY venue_name")->fetchAll();

// Get selected venue info
$selectedVenue = null;
$courts = [];
if ($venueId > 0) {
    $stmtV = $pdo->prepare("SELECT * FROM venues WHERE id = ? AND status = 'active'");
    $stmtV->execute([$venueId]);
    $selectedVenue = $stmtV->fetch();
    
    if ($selectedVenue) {
        $stmtC = $pdo->prepare("SELECT * FROM courts WHERE venue_id = ? AND status = 'active' ORDER BY court_name");
        $stmtC->execute([$venueId]);
        $courts = $stmtC->fetchAll();
    }
}

$pageTitle = 'Cek Ketersediaan Jadwal';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div style="padding-top:80px;min-height:100vh;">
    <div style="background:linear-gradient(135deg,var(--secondary),var(--primary-dark));padding:2.5rem 0;">
        <div class="container">
            <h1 style="color:var(--white);font-family:var(--font-heading);font-weight:800;font-size:1.8rem;">
                <i class="bi bi-calendar-check me-2"></i>Cek Ketersediaan Jadwal
            </h1>
            <p style="color:rgba(255,255,255,0.7);margin:0;">Pilih venue, lapangan, dan tanggal untuk melihat jadwal tersedia</p>
        </div>
    </div>
    
    <div class="container py-4">
        <?php renderFlash(); ?>
        
        <div class="row g-4">
            <!-- Form Selection -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);position:sticky;top:100px;">
                    <div class="card-body p-4">
                        <h5 style="font-family:var(--font-heading);font-weight:700;" class="mb-3">
                            <i class="bi bi-sliders me-2" style="color:var(--primary);"></i>Pilih Jadwal
                        </h5>
                        
                        <form id="checkForm">
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Venue</label>
                                <select id="venueSelect" class="form-select" required>
                                    <option value="">-- Pilih Venue --</option>
                                    <?php foreach ($venues as $v): ?>
                                        <option value="<?= $v['id'] ?>" <?= $v['id'] == $venueId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($v['venue_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Lapangan</label>
                                <select id="courtSelect" class="form-select" required>
                                    <option value="">-- Pilih Lapangan --</option>
                                    <?php foreach ($courts as $c): ?>
                                        <option value="<?= $c['id'] ?>" 
                                                data-price="<?= $c['price_per_hour'] ?>"
                                                <?= $c['id'] == $courtId ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['court_name']) ?> (<?= formatRupiah($c['price_per_hour']) ?>/jam)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold small">Tanggal</label>
                                <input type="date" id="bookingDate" class="form-control" 
                                       min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            
                            <button type="submit" class="btn btn-fkm w-100" id="btnCheck">
                                <i class="bi bi-search me-2"></i>Cek Jadwal
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Slot Grid -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm" style="border-radius:var(--radius-lg);">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 style="font-family:var(--font-heading);font-weight:700;margin:0;">
                                <i class="bi bi-grid me-2" style="color:var(--primary);"></i>Jadwal Tersedia
                            </h5>
                            <div class="d-flex gap-3" style="font-size:0.8rem;">
                                <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:rgba(16,185,129,0.2);"></span> Tersedia</span>
                                <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:rgba(239,68,68,0.2);"></span> Terisi</span>
                                <span><span class="d-inline-block rounded" style="width:12px;height:12px;background:var(--gray-200);"></span> Diblokir</span>
                            </div>
                        </div>
                        
                        <div id="slotContainer">
                            <div class="empty-state py-5">
                                <div class="empty-icon"><i class="bi bi-calendar3"></i></div>
                                <h5>Pilih Venue & Tanggal</h5>
                                <p>Pilih venue, lapangan, dan tanggal untuk melihat jadwal yang tersedia.</p>
                            </div>
                        </div>
                        
                        <!-- Booking Summary (hidden by default) -->
                        <div id="bookingSummary" class="mt-4 p-3 rounded" style="background:rgba(27,140,61,0.05);border:1px solid rgba(27,140,61,0.15);display:none;">
                            <h6 class="fw-bold mb-2"><i class="bi bi-receipt me-2"></i>Ringkasan Booking</h6>
                            <div class="row g-2 small">
                                <div class="col-6">Lapangan:</div><div class="col-6 fw-semibold" id="sumCourt">-</div>
                                <div class="col-6">Tanggal:</div><div class="col-6 fw-semibold" id="sumDate">-</div>
                                <div class="col-6">Jam:</div><div class="col-6 fw-semibold" id="sumTime">-</div>
                                <div class="col-6">Durasi:</div><div class="col-6 fw-semibold" id="sumDuration">-</div>
                                <div class="col-6">Total:</div><div class="col-6 fw-bold fs-5" style="color:var(--primary);" id="sumTotal">-</div>
                            </div>
                            <a href="#" id="btnProceedBooking" class="btn btn-fkm w-100 mt-3">
                                <i class="bi bi-check-circle me-2"></i>Lanjut Booking
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extraJS = '<script>
const BASE_URL = "' . BASE_URL . '";

let selectedSlots = [];
let courtPrice = 0;
let courtName = "";

// Load courts when venue changes
document.getElementById("venueSelect").addEventListener("change", function() {
    const venueId = this.value;
    const courtSelect = document.getElementById("courtSelect");
    courtSelect.innerHTML = "<option value=\"\">Memuat...</option>";
    
    if (!venueId) {
        courtSelect.innerHTML = "<option value=\"\">-- Pilih Lapangan --</option>";
        return;
    }
    
    fetch(BASE_URL + "/public/api/get-courts.php?venue_id=" + venueId)
        .then(r => r.json())
        .then(data => {
            courtSelect.innerHTML = "<option value=\"\">-- Pilih Lapangan --</option>";
            if (data.courts) {
                data.courts.forEach(c => {
                    courtSelect.innerHTML += `<option value="${c.id}" data-price="${c.price_per_hour}">${c.court_name} (Rp ${Number(c.price_per_hour).toLocaleString("id-ID")}/jam)</option>`;
                });
            }
        })
        .catch(() => {
            courtSelect.innerHTML = "<option value=\"\">-- Pilih Lapangan --</option>";
        });
});

// Check availability
document.getElementById("checkForm").addEventListener("submit", function(e) {
    e.preventDefault();
    const courtId = document.getElementById("courtSelect").value;
    const date = document.getElementById("bookingDate").value;
    
    if (!courtId || !date) {
        alert("Pilih lapangan dan tanggal terlebih dahulu.");
        return;
    }
    
    const opt = document.getElementById("courtSelect").selectedOptions[0];
    courtPrice = parseFloat(opt.dataset.price);
    courtName = opt.textContent.split("(")[0].trim();
    
    selectedSlots = [];
    document.getElementById("bookingSummary").style.display = "none";
    document.getElementById("slotContainer").innerHTML = "<div class=\"text-center py-4\"><div class=\"spinner-border text-success\" role=\"status\"></div><p class=\"text-muted mt-2\">Mengecek jadwal...</p></div>";
    
    fetch(BASE_URL + "/public/api/check-availability.php?court_id=" + courtId + "&booking_date=" + date)
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                document.getElementById("slotContainer").innerHTML = `<div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i>${data.message}</div>`;
                return;
            }
            renderSlots(data.slots, date);
        })
        .catch(err => {
            document.getElementById("slotContainer").innerHTML = "<div class=\"alert alert-danger\">Gagal memuat jadwal. Coba lagi.</div>";
        });
});

function renderSlots(slots, date) {
    let html = "<div class=\"slot-grid\">";
    slots.forEach(slot => {
        let cls = slot.status;
        let title = slot.reason || "";
        let onclick = slot.status === "available" ? `onclick="toggleSlot(this, \'${slot.start}\', \'${slot.end}\')"` : "";
        html += `<div class="time-slot ${cls}" ${onclick} title="${title}" data-start="${slot.start}" data-end="${slot.end}">
            <div class="fw-bold">${slot.start} - ${slot.end}</div>
            <div style="font-size:0.75rem;margin-top:2px;">${slot.status === "available" ? "Tersedia" : slot.status === "booked" ? "Terisi" : title || "Diblokir"}</div>
        </div>`;
    });
    html += "</div>";
    document.getElementById("slotContainer").innerHTML = html;
}

function toggleSlot(el, start, end) {
    const idx = selectedSlots.findIndex(s => s.start === start);
    if (idx > -1) {
        selectedSlots.splice(idx, 1);
        el.classList.remove("selected");
    } else {
        // Clear previous and allow only consecutive
        selectedSlots.push({ start, end });
        selectedSlots.sort((a, b) => a.start.localeCompare(b.start));
        
        // Validate consecutive
        let valid = true;
        for (let i = 1; i < selectedSlots.length; i++) {
            if (selectedSlots[i].start !== selectedSlots[i-1].end) {
                valid = false;
                break;
            }
        }
        
        if (!valid) {
            selectedSlots = [{ start, end }];
            document.querySelectorAll(".time-slot.selected").forEach(s => s.classList.remove("selected"));
        }
        
        el.classList.add("selected");
    }
    
    // Highlight only selected
    document.querySelectorAll(".time-slot.available").forEach(s => {
        const sStart = s.dataset.start;
        if (selectedSlots.find(sl => sl.start === sStart)) {
            s.classList.add("selected");
        } else {
            s.classList.remove("selected");
        }
    });
    
    updateSummary();
}

function updateSummary() {
    const summary = document.getElementById("bookingSummary");
    if (selectedSlots.length === 0) {
        summary.style.display = "none";
        return;
    }
    
    summary.style.display = "block";
    const first = selectedSlots[0];
    const last = selectedSlots[selectedSlots.length - 1];
    const duration = selectedSlots.length;
    const total = duration * courtPrice;
    const date = document.getElementById("bookingDate").value;
    
    document.getElementById("sumCourt").textContent = courtName;
    document.getElementById("sumDate").textContent = date;
    document.getElementById("sumTime").textContent = first.start + " - " + last.end;
    document.getElementById("sumDuration").textContent = duration + " jam";
    document.getElementById("sumTotal").textContent = "Rp " + total.toLocaleString("id-ID");
    
    const courtId = document.getElementById("courtSelect").value;
    const venueId = document.getElementById("venueSelect").value;
    document.getElementById("btnProceedBooking").href = 
        BASE_URL + "/user/booking.php?venue_id=" + venueId + "&court_id=" + courtId + 
        "&date=" + date + "&start=" + first.start + "&duration=" + duration;
}
</script>';

include __DIR__ . '/../includes/footer.php';
?>
