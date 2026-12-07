<?php
$pageTitle = 'E-Ticket - TicketBook';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT bk.*, u.name AS passenger_name, u.phone,
           s.transport_type, s.travel_date, s.departure_time, s.arrival_time,
           r.origin, r.destination,
           COALESCE(b.bus_name, t.train_name) AS vehicle_name,
           COALESCE(b.bus_number, t.train_number) AS vehicle_number,
           p.payment_method, p.transaction_id
    FROM bookings bk
    JOIN users u ON u.id = bk.user_id
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    LEFT JOIN buses b ON b.id = s.bus_id
    LEFT JOIN trains t ON t.id = s.train_id
    LEFT JOIN payments p ON p.booking_id = bk.id AND p.status = 'paid'
    WHERE bk.id = ? AND (bk.user_id = ? OR ? = 'admin')
");
$stmt->execute([$id, $_SESSION['user']['id'], $_SESSION['user']['role']]);
$ticket = $stmt->fetch();

if (!$ticket) {
    flash('danger', 'Ticket not found.');
    redirect('booking/my-bookings.php');
}
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm border-primary">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-ticket-perforated me-1"></i>Official E-Ticket</span>
                <span>Ref: <?= e($ticket['booking_ref']) ?></span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-6">
                        <small class="text-muted">Passenger</small>
                        <div class="fw-bold"><?= e($ticket['passenger_name']) ?></div>
                        <small><?= e($ticket['phone']) ?></small>
                    </div>
                    <div class="col-6 text-end">
                        <small class="text-muted">Status</small><br>
                        <span class="badge bg-success text-uppercase"><?= e($ticket['status']) ?></span>
                    </div>
                    <div class="col-12 border-top pt-3">
                        <h5 class="fw-bold mb-1"><?= e($ticket['origin']) ?> &rarr; <?= e($ticket['destination']) ?></h5>
                        <p class="mb-0 text-muted small text-uppercase">
                            <?= e($ticket['transport_type']) ?>: <?= e($ticket['vehicle_name']) ?> (<?= e($ticket['vehicle_number']) ?>)
                        </p>
                    </div>
                    <div class="col-4">
                        <small class="text-muted">Travel Date</small>
                        <div class="fw-semibold"><?= e($ticket['travel_date']) ?></div>
                    </div>
                    <div class="col-4">
                        <small class="text-muted">Departure</small>
                        <div class="fw-semibold"><?= e(substr($ticket['departure_time'], 0, 5)) ?></div>
                    </div>
                    <div class="col-4">
                        <small class="text-muted">Seats</small>
                        <div class="fw-bold text-primary"><?= e($ticket['seat_numbers']) ?></div>
                    </div>
                    <div class="col-12 border-top pt-3 d-flex justify-content-between">
                        <span>Paid via <?= e($ticket['payment_method'] ?? 'N/A') ?> (<code><?= e($ticket['transaction_id'] ?? '-') ?></code>)</span>
                        <strong class="fs-5">&#2547;<?= number_format((float)$ticket['total_amount'], 2) ?></strong>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between no-print">
                <a href="<?= e(url('booking/my-bookings.php')) ?>" class="btn btn-outline-secondary btn-sm">Back</a>
                <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i>Print Ticket</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
