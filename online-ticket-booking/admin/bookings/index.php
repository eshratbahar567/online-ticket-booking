<?php
$pageTitle = 'Manage Bookings - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['status'])) {
    verify_csrf();
    $bookingId = (int)$_POST['booking_id'];
    $status = $_POST['status'];
    if (in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$status, $bookingId]);
        if ($status === 'cancelled') {
            $pdo->prepare('DELETE FROM booked_seats WHERE booking_id = ?')->execute([$bookingId]);
        }
        $pdo->commit();
        flash('success', 'Booking status updated.');
    }
    redirect('admin/bookings/index.php');
}

$bookings = $pdo->query("
    SELECT bk.*, u.name AS customer_name, r.origin, r.destination, s.travel_date
    FROM bookings bk
    JOIN users u ON u.id = bk.user_id
    JOIN schedules s ON s.id = bk.schedule_id
    JOIN routes r ON r.id = s.route_id
    ORDER BY bk.created_at DESC
")->fetchAll();
?>

<h3 class="fw-bold mb-3">All Bookings</h3>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Ref</th><th>Customer</th><th>Route &amp; Date</th><th>Seats</th><th>Total</th><th>Status</th><th>Update</th></tr></thead>
        <tbody>
            <?php foreach ($bookings as $bk): ?>
                <tr>
                    <td><code><?= e($bk['booking_ref']) ?></code></td>
                    <td><?= e($bk['customer_name']) ?></td>
                    <td><?= e($bk['origin']) ?> &rarr; <?= e($bk['destination']) ?><br><small class="text-muted"><?= e($bk['travel_date']) ?></small></td>
                    <td><?= e($bk['seat_numbers']) ?></td>
                    <td>&#2547;<?= number_format((float)$bk['total_amount'], 2) ?></td>
                    <td><span class="badge bg-secondary text-uppercase"><?= e($bk['status']) ?></span></td>
                    <td>
                        <form method="POST" class="d-flex gap-1">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="booking_id" value="<?= (int)$bk['id'] ?>">
                            <select name="status" class="form-select form-select-sm" style="width:auto">
                                <?php foreach (['pending', 'confirmed', 'cancelled'] as $st): ?>
                                    <option value="<?= $st ?>" <?= $bk['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
