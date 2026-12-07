<?php
$pageTitle = 'TicketBook - Home';
require_once __DIR__ . '/includes/header.php';

// Load distinct cities for dropdowns & featured schedules
$cities = $pdo->query("SELECT DISTINCT origin AS city FROM routes UNION SELECT DISTINCT destination AS city FROM routes ORDER BY city")->fetchAll();
$upcoming = $pdo->query("
    SELECT s.*, r.origin, r.destination, r.estimated_duration,
           COALESCE(b.bus_name, t.train_name) AS vehicle_name,
           COALESCE(b.bus_type, t.train_class) AS vehicle_class
    FROM schedules s
    JOIN routes r ON r.id = s.route_id
    LEFT JOIN buses b ON b.id = s.bus_id
    LEFT JOIN trains t ON t.id = s.train_id
    WHERE s.status = 'active' AND s.travel_date >= CURDATE()
    ORDER BY s.travel_date, s.departure_time
    LIMIT 6
")->fetchAll();
?>

<section class="hero-banner text-white p-4 p-md-5 mb-4 shadow-sm">
    <div class="row align-items-center">
        <div class="col-lg-6 mb-4 mb-lg-0">
            <h1 class="display-6 fw-bold">Book Bus &amp; Train Tickets Online</h1>
            <p class="lead mb-0">Fast, simple, and reliable seat reservation across Bangladesh.</p>
        </div>
        <div class="col-lg-6">
            <div class="card text-dark shadow">
                <div class="card-body p-4">
                    <h5 class="card-title fw-bold mb-3"><i class="bi bi-search me-1"></i>Search Trips</h5>
                    <form id="homeSearchForm" method="GET" action="<?= e(url('bus/search.php')) ?>">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Transport Type</label>
                                <select class="form-select" id="transportSelect" onchange="this.form.action = this.value === 'train' ? '<?= e(url('train/search.php')) ?>' : '<?= e(url('bus/search.php')) ?>'">
                                    <option value="bus">Bus</option>
                                    <option value="train">Train</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Travel Date</label>
                                <input type="date" name="date" class="form-control" min="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">From</label>
                                <select name="origin" class="form-select">
                                    <option value="">Any City</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= e($c['city']) ?>"><?= e($c['city']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">To</label>
                                <select name="destination" class="form-select">
                                    <option value="">Any City</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= e($c['city']) ?>"><?= e($c['city']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 mt-3">
                                <button type="submit" class="btn btn-primary w-100 fw-semibold">Find Tickets</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<h4 class="fw-bold mb-3">Upcoming Schedules</h4>
<div class="row g-3">
    <?php foreach ($upcoming as $trip): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                <div class="card-body">
                    <span class="badge bg-<?= $trip['transport_type'] === 'bus' ? 'primary' : 'success' ?> mb-2 text-uppercase">
                        <?= e($trip['transport_type']) ?> &bull; <?= e($trip['vehicle_class']) ?>
                    </span>
                    <h5 class="card-title mb-1"><?= e($trip['origin']) ?> &rarr; <?= e($trip['destination']) ?></h5>
                    <p class="text-muted small mb-2"><?= e($trip['vehicle_name']) ?></p>
                    <p class="small mb-3">
                        <i class="bi bi-calendar me-1"></i><?= e($trip['travel_date']) ?>
                        &nbsp;|&nbsp;
                        <i class="bi bi-clock me-1"></i><?= e(substr($trip['departure_time'], 0, 5)) ?>
                    </p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-primary fs-5">&#2547;<?= number_format((float)$trip['fare'], 2) ?></span>
                        <a href="<?= e(url('booking/select-seat.php?schedule_id=' . $trip['id'])) ?>" class="btn btn-sm btn-outline-primary">Select Seats</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$upcoming): ?>
        <div class="col-12"><div class="alert alert-info">No upcoming schedules found. Login as admin to add schedules.</div></div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
