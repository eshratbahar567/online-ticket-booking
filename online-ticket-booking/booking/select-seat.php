<?php
$pageTitle = 'Select Seats - TicketBook';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$scheduleId = (int)($_GET['schedule_id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT s.*, r.origin, r.destination, r.estimated_duration,
           COALESCE(b.bus_name, t.train_name) AS vehicle_name,
           COALESCE(b.bus_type, t.train_class) AS vehicle_class,
           COALESCE(b.total_seats, t.total_seats) AS total_seats
    FROM schedules s
    JOIN routes r ON r.id = s.route_id
    LEFT JOIN buses b ON b.id = s.bus_id
    LEFT JOIN trains t ON t.id = s.train_id
    WHERE s.id = ? AND s.status = 'active'
");
$stmt->execute([$scheduleId]);
$schedule = $stmt->fetch();

if (!$schedule) {
    flash('danger', 'Schedule not found or inactive.');
    redirect('index.php');
}

// Build valid seat labels (A1..A4, B1..B4, ...)
$allSeats = [];
$totalSeats = (int)$schedule['total_seats'];
for ($i = 0; $i < $totalSeats; $i++) {
    $allSeats[] = chr(65 + intdiv($i, 4)) . (($i % 4) + 1);
}

$bookedStmt = $pdo->prepare('SELECT seat_number FROM booked_seats WHERE schedule_id = ?');
$bookedStmt->execute([$scheduleId]);
$bookedSeats = $bookedStmt->fetchAll(PDO::FETCH_COLUMN);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $chosen = array_values(array_unique(array_filter(explode(',', $_POST['seats'] ?? ''))));
    $chosen = array_intersect($chosen, $allSeats);

    if (count($chosen) < 1 || count($chosen) > 6) {
        flash('danger', 'Please select between 1 and 6 valid seats.');
        redirect('booking/select-seat.php?schedule_id=' . $scheduleId);
    }

    try {
        $pdo->beginTransaction();

        $bookingRef = 'TB-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 7));
        $seatCount = count($chosen);
        $totalAmount = $seatCount * (float)$schedule['fare'];

        $ins = $pdo->prepare('INSERT INTO bookings (booking_ref, user_id, schedule_id, seat_numbers, seat_count, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$bookingRef, $_SESSION['user']['id'], $scheduleId, implode(', ', $chosen), $seatCount, $totalAmount, 'pending']);
        $bookingId = (int)$pdo->lastInsertId();

        $seatIns = $pdo->prepare('INSERT INTO booked_seats (schedule_id, booking_id, seat_number) VALUES (?, ?, ?)');
        foreach ($chosen as $seat) {
            $seatIns->execute([$scheduleId, $bookingId, $seat]);
        }

        $pdo->commit();
        redirect('payment/checkout.php?booking_id=' . $bookingId);
    } catch (PDOException $e) {
        $pdo->rollBack();
        flash('danger', 'One or more selected seats were already booked. Please choose again.');
        redirect('booking/select-seat.php?schedule_id=' . $scheduleId);
    }
}
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h4 class="fw-bold mb-1"><?= e($schedule['origin']) ?> &rarr; <?= e($schedule['destination']) ?></h4>
                <p class="text-muted small mb-3">
                    <?= e($schedule['vehicle_name']) ?> (<?= e($schedule['vehicle_class']) ?>) &bull;
                    <?= e($schedule['travel_date']) ?> at <?= e(substr($schedule['departure_time'], 0, 5)) ?>
                </p>

                <div class="d-flex gap-3 small mb-3">
                    <span><span class="badge bg-white text-primary border border-primary">A1</span> Available</span>
                    <span><span class="badge bg-success">A1</span> Selected</span>
                    <span><span class="badge bg-secondary">A1</span> Booked</span>
                </div>

                <form id="seatForm" method="POST"
                      data-fare="<?= e($schedule['fare']) ?>"
                      data-api-url="<?= e(url('booking/seats-api.php?schedule_id=' . $scheduleId)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="seats" id="selectedSeatsInput" value="">

                    <div class="seat-grid mb-4">
                        <?php foreach ($allSeats as $seat): ?>
                            <?php $isBooked = in_array($seat, $bookedSeats, true); ?>
                            <button type="button"
                                    class="seat-btn <?= $isBooked ? 'booked' : '' ?>"
                                    data-seat="<?= e($seat) ?>"
                                    <?= $isBooked ? 'disabled' : '' ?>>
                                <?= e($seat) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" id="confirmSeatsBtn" class="btn btn-primary" disabled>
                        Proceed to Payment
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Booking Summary</h5>
                <ul class="list-group list-group-flush mb-3">
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Fare per Seat</span>
                        <strong>&#2547;<?= number_format((float)$schedule['fare'], 2) ?></strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between">
                        <span>Selected Seats</span>
                        <strong id="selectedSeatsText">None</strong>
                    </li>
                    <li class="list-group-item d-flex justify-content-between fs-5">
                        <span>Total Fare</span>
                        <strong class="text-primary">&#2547;<span id="totalFareText">0.00</span></strong>
                    </li>
                </ul>
                <p class="small text-muted mb-0">Seats are locked once you proceed to payment. Maximum 6 seats per booking.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
