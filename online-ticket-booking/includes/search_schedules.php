<?php
// Shared search page logic for both bus/search.php and train/search.php
$type = $transportType ?? 'bus';
$label = ucfirst($type);
$pageTitle = "$label Search - TicketBook";
require_once __DIR__ . '/header.php';

$origin = trim($_GET['origin'] ?? '');
$destination = trim($_GET['destination'] ?? '');
$date = trim($_GET['date'] ?? '');

$cities = $pdo->query("SELECT DISTINCT origin AS city FROM routes UNION SELECT DISTINCT destination AS city FROM routes ORDER BY city")->fetchAll();

$sql = "
    SELECT s.*, r.origin, r.destination, r.estimated_duration,
           COALESCE(b.bus_name, t.train_name) AS vehicle_name,
           COALESCE(b.bus_number, t.train_number) AS vehicle_number,
           COALESCE(b.bus_type, t.train_class) AS vehicle_class,
           COALESCE(b.total_seats, t.total_seats) AS total_seats,
           (SELECT COUNT(*) FROM booked_seats bs WHERE bs.schedule_id = s.id) AS booked_count
    FROM schedules s
    JOIN routes r ON r.id = s.route_id
    LEFT JOIN buses b ON b.id = s.bus_id
    LEFT JOIN trains t ON t.id = s.train_id
    WHERE s.transport_type = ? AND s.status = 'active' AND s.travel_date >= CURDATE()
";
$params = [$type];

if ($origin !== '') {
    $sql .= ' AND r.origin = ?';
    $params[] = $origin;
}
if ($destination !== '') {
    $sql .= ' AND r.destination = ?';
    $params[] = $destination;
}
if ($date !== '') {
    $sql .= ' AND s.travel_date = ?';
    $params[] = $date;
}
$sql .= ' ORDER BY s.travel_date, s.departure_time';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$schedules = $stmt->fetchAll();
?>

<h3 class="fw-bold mb-3">
    <i class="bi bi-<?= $type === 'bus' ? 'bus-front' : 'train-front' ?> me-2 text-primary"></i>
    Search <?= e($label) ?> Schedules
</h3>

<form method="GET" class="card card-body shadow-sm mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small fw-semibold">From</label>
            <select name="origin" class="form-select">
                <option value="">All Origins</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= e($c['city']) ?>" <?= $origin === $c['city'] ? 'selected' : '' ?>><?= e($c['city']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">To</label>
            <select name="destination" class="form-select">
                <option value="">All Destinations</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?= e($c['city']) ?>" <?= $destination === $c['city'] ? 'selected' : '' ?>><?= e($c['city']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Date</label>
            <input type="date" name="date" class="form-control" value="<?= e($date) ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100">Search</button>
            <a href="<?= e(url($type . '/search.php')) ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </div>
</form>

<?php if ($schedules): ?>
    <div class="row g-3">
        <?php foreach ($schedules as $s): ?>
            <?php $available = max(0, (int)$s['total_seats'] - (int)$s['booked_count']); ?>
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                        <div>
                            <h5 class="mb-1 fw-bold"><?= e($s['vehicle_name']) ?> <small class="text-muted fw-normal">(<?= e($s['vehicle_number']) ?>)</small></h5>
                            <p class="mb-1">
                                <span class="badge bg-secondary"><?= e($s['vehicle_class']) ?></span>
                                <strong class="ms-2"><?= e($s['origin']) ?> &rarr; <?= e($s['destination']) ?></strong>
                                <span class="text-muted small ms-2">(<?= e($s['estimated_duration']) ?>)</span>
                            </p>
                            <small class="text-muted">
                                Date: <?= e($s['travel_date']) ?> | Departure: <?= e(substr($s['departure_time'], 0, 5)) ?> | Arrival: <?= e(substr($s['arrival_time'], 0, 5)) ?>
                            </small>
                        </div>
                        <div class="text-md-end">
                            <div class="fw-bold text-primary fs-5">&#2547;<?= number_format((float)$s['fare'], 2) ?></div>
                            <div class="small text-<?= $available > 0 ? 'success' : 'danger' ?> mb-2">
                                <?= $available ?> seats available
                            </div>
                            <a href="<?= e(url('booking/select-seat.php?schedule_id=' . $s['id'])) ?>"
                               class="btn btn-primary btn-sm <?= $available === 0 ? 'disabled' : '' ?>">
                                Book Seats
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">No <?= e($type) ?> schedules matched your search.</div>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
