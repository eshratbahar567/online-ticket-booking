<?php
$pageTitle = 'Reports - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

$byType = $pdo->query("
    SELECT s.transport_type,
           COUNT(bk.id) AS total_bookings,
           COALESCE(SUM(bk.seat_count), 0) AS total_seats,
           COALESCE(SUM(CASE WHEN bk.status = 'confirmed' THEN bk.total_amount ELSE 0 END), 0) AS confirmed_revenue
    FROM schedules s
    LEFT JOIN bookings bk ON bk.schedule_id = s.id
    GROUP BY s.transport_type
")->fetchAll();

$byRoute = $pdo->query("
    SELECT r.origin, r.destination,
           COUNT(bk.id) AS booking_count,
           COALESCE(SUM(CASE WHEN bk.status = 'confirmed' THEN bk.total_amount ELSE 0 END), 0) AS revenue
    FROM routes r
    LEFT JOIN schedules s ON s.route_id = r.id
    LEFT JOIN bookings bk ON bk.schedule_id = s.id
    GROUP BY r.id, r.origin, r.destination
    ORDER BY revenue DESC
")->fetchAll();
?>

<h3 class="fw-bold mb-3">Sales &amp; Booking Reports</h3>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">By Transport Type</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Type</th><th>Bookings</th><th>Seats</th><th>Revenue</th></tr></thead>
                    <tbody>
                        <?php foreach ($byType as $row): ?>
                            <tr>
                                <td class="text-uppercase fw-semibold"><?= e($row['transport_type']) ?></td>
                                <td><?= (int)$row['total_bookings'] ?></td>
                                <td><?= (int)$row['total_seats'] ?></td>
                                <td>&#2547;<?= number_format((float)$row['confirmed_revenue'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">By Route</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Route</th><th>Bookings</th><th>Revenue</th></tr></thead>
                    <tbody>
                        <?php foreach ($byRoute as $row): ?>
                            <tr>
                                <td><?= e($row['origin']) ?> &rarr; <?= e($row['destination']) ?></td>
                                <td><?= (int)$row['booking_count'] ?></td>
                                <td>&#2547;<?= number_format((float)$row['revenue'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
