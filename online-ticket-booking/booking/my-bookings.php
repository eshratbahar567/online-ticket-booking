<?php
$pageTitle = 'My Bookings - TicketBook';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    verify_csrf();
    $cancelId = (int)$_POST['cancel_id'];

    $pdo->beginTransaction();
    $upd = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status != 'cancelled'");
    $upd->execute([$cancelId, $_SESSION['user']['id']]);
    if ($upd->rowCount() > 0) {
        $pdo->prepare('DELETE FROM booked_seats WHERE booking_id = ?')->execute([$cancelId]);
        $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE booking_id = ? AND status = 'paid'")->execute([$cancelId]);
        flash('info', 'Booking cancelled and seats released.');
    }
    $pdo->commit();
    redirect('booking/my-bookings.php');
}

$stmt = $pdo->prepare("
    SELECT bk.*, s.transport_type, s.travel_date, s.departure_time,
           r.origin, r.destination,
           COALESCE(b.bus_name, t.train_name) AS vehicle_name
    FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    LEFT JOIN buses b ON b.id = s.bus_id
    LEFT JOIN trains t ON t.id = s.train_id
    WHERE bk.user_id = ?
    ORDER BY bk.created_at DESC
");
$stmt->execute([$_SESSION['user']['id']]);
$bookings = $stmt->fetchAll();
?>

<h3 class="fw-bold mb-3">My Bookings</h3>

<?php if ($bookings): ?>
    <div class="table-responsive bg-white rounded shadow-sm p-3">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Ref</th>
                    <th>Trip</th>
                    <th>Date &amp; Time</th>
                    <th>Seats</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $bk): ?>
                    <tr>
                        <td><code><?= e($bk['booking_ref']) ?></code></td>
                        <td>
                            <strong><?= e($bk['origin']) ?> &rarr; <?= e($bk['destination']) ?></strong><br>
                            <small class="text-muted text-uppercase"><?= e($bk['transport_type']) ?>: <?= e($bk['vehicle_name']) ?></small>
                        </td>
                        <td><?= e($bk['travel_date']) ?><br><small class="text-muted"><?= e(substr($bk['departure_time'], 0, 5)) ?></small></td>
                        <td><?= e($bk['seat_numbers']) ?></td>
                        <td>&#2547;<?= number_format((float)$bk['total_amount'], 2) ?></td>
                        <td>
                            <?php $badge = match($bk['status']) { 'confirmed' => 'success', 'pending' => 'warning', default => 'secondary' }; ?>
                            <span class="badge bg-<?= $badge ?> text-uppercase"><?= e($bk['status']) ?></span>
                        </td>
                        <td class="d-flex gap-1">
                            <?php if ($bk['status'] === 'pending'): ?>
                                <a href="<?= e(url('payment/checkout.php?booking_id=' . $bk['id'])) ?>" class="btn btn-sm btn-success">Pay</a>
                            <?php endif; ?>
                            <?php if ($bk['status'] === 'confirmed'): ?>
                                <a href="<?= e(url('booking/ticket.php?id=' . $bk['id'])) ?>" class="btn btn-sm btn-outline-primary">Ticket</a>
                            <?php endif; ?>
                            <?php if ($bk['status'] !== 'cancelled'): ?>
                                <form method="POST" onsubmit="return confirm('Cancel this booking?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="cancel_id" value="<?= (int)$bk['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <div class="alert alert-info">You have no bookings yet. <a href="<?= e(url('index.php')) ?>">Search trips now</a>.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
