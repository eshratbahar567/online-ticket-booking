<?php
$pageTitle = 'Payment Checkout - TicketBook';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$bookingId = (int)($_GET['booking_id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT bk.*, r.origin, r.destination, s.travel_date, s.departure_time
    FROM bookings bk
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    WHERE bk.id = ? AND bk.user_id = ?
");
$stmt->execute([$bookingId, $_SESSION['user']['id']]);
$booking = $stmt->fetch();

if (!$booking) {
    flash('danger', 'Booking not found.');
    redirect('booking/my-bookings.php');
}
if ($booking['status'] === 'confirmed') {
    redirect('booking/ticket.php?id=' . $bookingId);
}
if ($booking['status'] === 'cancelled') {
    flash('warning', 'This booking has been cancelled.');
    redirect('booking/my-bookings.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $method = $_POST['payment_method'] ?? '';
    $account = preg_replace('/\s+/', '', $_POST['account_number'] ?? '');
    $allowed = ['Card', 'bKash', 'Nagad', 'Rocket'];

    if (!in_array($method, $allowed, true)) {
        $error = 'Please choose a valid payment method.';
    } elseif ($method === 'Card' && !preg_match('/^\d{12,19}$/', $account)) {
        $error = 'Card number must be 12 to 19 digits.';
    } elseif ($method !== 'Card' && !preg_match('/^01\d{9}$/', $account)) {
        $error = 'Mobile wallet number must be 11 digits starting with 01.';
    } else {
        $pdo->beginTransaction();
        $txnId = 'TXN-' . strtoupper(bin2hex(random_bytes(5)));
        $pay = $pdo->prepare('INSERT INTO payments (booking_id, user_id, payment_method, transaction_id, amount, status) VALUES (?, ?, ?, ?, ?, ?)');
        $pay->execute([$bookingId, $_SESSION['user']['id'], $method, $txnId, $booking['total_amount'], 'paid']);

        $upd = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
        $upd->execute([$bookingId]);
        $pdo->commit();

        flash('success', 'Payment successful! Your ticket is confirmed.');
        redirect('booking/ticket.php?id=' . $bookingId);
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">Complete Payment</h4>
                <div class="alert alert-light border small">
                    <strong>Ref:</strong> <?= e($booking['booking_ref']) ?> |
                    <strong>Route:</strong> <?= e($booking['origin']) ?> &rarr; <?= e($booking['destination']) ?><br>
                    <strong>Seats:</strong> <?= e($booking['seat_numbers']) ?> |
                    <strong>Total:</strong> <span class="text-primary fw-bold">&#2547;<?= number_format((float)$booking['total_amount'], 2) ?></span>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger small"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="bKash">bKash</option>
                            <option value="Nagad">Nagad</option>
                            <option value="Rocket">Rocket</option>
                            <option value="Card">Debit / Credit Card</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Account / Card Number</label>
                        <input type="text" name="account_number" class="form-control" placeholder="017XXXXXXXX or 16-digit card" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">
                        Pay &#2547;<?= number_format((float)$booking['total_amount'], 2) ?> (Simulated)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
