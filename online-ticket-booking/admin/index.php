<?php
$pageTitle = 'Admin Dashboard - TicketBook';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../includes/admin_nav.php';

$stats = [
    'Users'     => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'Routes'    => (int)$pdo->query('SELECT COUNT(*) FROM routes')->fetchColumn(),
    'Buses'     => (int)$pdo->query('SELECT COUNT(*) FROM buses')->fetchColumn(),
    'Trains'    => (int)$pdo->query('SELECT COUNT(*) FROM trains')->fetchColumn(),
    'Schedules' => (int)$pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn(),
    'Bookings'  => (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn(),
];
$revenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid'")->fetchColumn();
?>

<h3 class="fw-bold mb-3">Admin Dashboard</h3>

<div class="row g-3 mb-4">
    <?php foreach ($stats as $label => $count): ?>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card shadow-sm text-center">
                <div class="card-body">
                    <div class="text-muted small"><?= e($label) ?></div>
                    <div class="fs-3 fw-bold text-primary"><?= $count ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card shadow-sm border-success">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div class="text-muted small">Total Paid Revenue</div>
            <div class="fs-2 fw-bold text-success">&#2547;<?= number_format($revenue, 2) ?></div>
        </div>
        <a href="<?= e(url('admin/reports/index.php')) ?>" class="btn btn-outline-success">View Detailed Reports</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
