<?php
$pageTitle = 'Manage Schedules - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM schedules WHERE id = ?')->execute([(int)$_POST['delete_id']]);
        flash('info', 'Schedule deleted.');
    } else {
        $type = $_POST['transport_type'] === 'train' ? 'train' : 'bus';
        $busId = $type === 'bus' ? (int)($_POST['bus_id'] ?? 0) : null;
        $trainId = $type === 'train' ? (int)($_POST['train_id'] ?? 0) : null;
        $routeId = (int)($_POST['route_id'] ?? 0);
        $date = $_POST['travel_date'] ?? '';
        $dep = $_POST['departure_time'] ?? '';
        $arr = $_POST['arrival_time'] ?? '';
        $fare = (float)($_POST['fare'] ?? 0);

        if ($routeId > 0 && ($busId || $trainId) && $date && $dep && $arr && $fare > 0) {
            $stmt = $pdo->prepare('INSERT INTO schedules (transport_type, bus_id, train_id, route_id, travel_date, departure_time, arrival_time, fare) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$type, $busId, $trainId, $routeId, $date, $dep, $arr, $fare]);
            flash('success', 'Schedule added.');
        } else {
            flash('danger', 'Please complete all schedule fields.');
        }
    }
    redirect('admin/schedules/index.php');
}

$routes = $pdo->query('SELECT * FROM routes ORDER BY origin')->fetchAll();
$buses = $pdo->query('SELECT * FROM buses ORDER BY bus_name')->fetchAll();
$trains = $pdo->query('SELECT * FROM trains ORDER BY train_name')->fetchAll();
$schedules = $pdo->query("
    SELECT s.*, r.origin, r.destination, COALESCE(b.bus_name, t.train_name) AS vehicle_name
    FROM schedules s
    JOIN routes r ON r.id = s.route_id
    LEFT JOIN buses b ON b.id = s.bus_id
    LEFT JOIN trains t ON t.id = s.train_id
    ORDER BY s.travel_date DESC, s.departure_time
")->fetchAll();
?>

<h3 class="fw-bold mb-3">Manage Schedules</h3>

<form method="POST" class="card card-body shadow-sm mb-4">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small">Type</label>
            <select name="transport_type" id="schedType" class="form-select" onchange="toggleVehicle()">
                <option value="bus">Bus</option>
                <option value="train">Train</option>
            </select>
        </div>
        <div class="col-md-3" id="busField">
            <label class="form-label small">Bus</label>
            <select name="bus_id" class="form-select">
                <?php foreach ($buses as $b): ?>
                    <option value="<?= (int)$b['id'] ?>"><?= e($b['bus_name']) ?> (<?= e($b['bus_type']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-none" id="trainField">
            <label class="form-label small">Train</label>
            <select name="train_id" class="form-select">
                <?php foreach ($trains as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= e($t['train_name']) ?> (<?= e($t['train_class']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small">Route</label>
            <select name="route_id" class="form-select" required>
                <?php foreach ($routes as $r): ?>
                    <option value="<?= (int)$r['id'] ?>"><?= e($r['origin']) ?> &rarr; <?= e($r['destination']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Date</label>
            <input type="date" name="travel_date" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Fare (&#2547;)</label>
            <input type="number" step="0.01" name="fare" class="form-control" min="50" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Departure</label>
            <input type="time" name="departure_time" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Arrival</label>
            <input type="time" name="arrival_time" class="form-control" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Add Schedule</button>
        </div>
    </div>
</form>

<script>
function toggleVehicle() {
    const isTrain = document.getElementById('schedType').value === 'train';
    document.getElementById('busField').classList.toggle('d-none', isTrain);
    document.getElementById('trainField').classList.toggle('d-none', !isTrain);
}
</script>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Type</th><th>Vehicle</th><th>Route</th><th>Date</th><th>Time</th><th>Fare</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($schedules as $s): ?>
                <tr>
                    <td class="text-uppercase"><span class="badge bg-secondary"><?= e($s['transport_type']) ?></span></td>
                    <td><?= e($s['vehicle_name']) ?></td>
                    <td><?= e($s['origin']) ?> &rarr; <?= e($s['destination']) ?></td>
                    <td><?= e($s['travel_date']) ?></td>
                    <td><?= e(substr($s['departure_time'], 0, 5)) ?> - <?= e(substr($s['arrival_time'], 0, 5)) ?></td>
                    <td>&#2547;<?= number_format((float)$s['fare'], 2) ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this schedule?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="delete_id" value="<?= (int)$s['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
