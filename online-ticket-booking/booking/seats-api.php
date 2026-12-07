<?php
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
$scheduleId = (int)($_GET['schedule_id'] ?? 0);

if ($scheduleId <= 0) {
    echo json_encode(['error' => 'Invalid schedule_id', 'booked' => []]);
    exit;
}

$stmt = $pdo->prepare('SELECT seat_number FROM booked_seats WHERE schedule_id = ?');
$stmt->execute([$scheduleId]);
$booked = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo json_encode(['schedule_id' => $scheduleId, 'booked' => $booked]);
