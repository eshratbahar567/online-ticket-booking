<?php
// Reusable navigation bar for all Admin Panel pages
$currentPath = $_SERVER['SCRIPT_NAME'] ?? '';
$adminLinks = [
    'admin/index.php'           => ['Dashboard', 'bi-speedometer2'],
    'admin/routes/index.php'    => ['Routes', 'bi-signpost-split'],
    'admin/buses/index.php'     => ['Buses', 'bi-bus-front'],
    'admin/trains/index.php'    => ['Trains', 'bi-train-front'],
    'admin/schedules/index.php' => ['Schedules', 'bi-calendar-event'],
    'admin/bookings/index.php'  => ['Bookings', 'bi-ticket-detailed'],
    'admin/payments/index.php'  => ['Payments', 'bi-credit-card'],
    'admin/users/index.php'     => ['Users', 'bi-people'],
    'admin/reports/index.php'   => ['Reports', 'bi-bar-chart'],
];
?>
<div class="d-flex flex-wrap gap-2 mb-4 pb-2 border-bottom">
    <?php foreach ($adminLinks as $path => [$label, $icon]): ?>
        <?php $active = str_ends_with($currentPath, '/' . $path); ?>
        <a href="<?= e(url($path)) ?>" class="btn btn-sm <?= $active ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="bi <?= e($icon) ?> me-1"></i><?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>
