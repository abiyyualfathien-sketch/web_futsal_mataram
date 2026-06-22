<?php
/**
 * FutsalKota Mataram - API: Get Courts by Venue
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/database.php';

$venueId = (int)($_GET['venue_id'] ?? 0);
if ($venueId <= 0) {
    echo json_encode(['courts' => []]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, court_name, court_type, price_per_hour FROM courts WHERE venue_id = ? AND status = 'active' ORDER BY court_name");
$stmt->execute([$venueId]);
echo json_encode(['courts' => $stmt->fetchAll()]);
