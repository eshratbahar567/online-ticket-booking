<?php
$pageTitle = 'Manage Routes - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM routes WHERE id = ?')->execute([(int)$_POST['delete_id']]);
        flash('info', 'Route deleted.');
    } else {
        $origin = trim($_POST['origin'] ?? '');
        $destination = trim($_POST['destination'] ?? '');
        $distance = (int)($_POST['distance_km'] ?? 0);
        $duration = trim($_POST['estimated_duration'] ?? '');
        if ($origin && $destination && $distance > 0 && $duration) {
            $pdo->prepare('INSERT INTO routes (origin, destination, distance_km, estimated_duration) VALUES (?, ?, ?, ?)')
                ->execute([$origin, $destination, $distance, $duration]);
            flash('success', 'Route added.');
        } else {
            flash('danger', 'All route fields are required.');
        }
    }
    redirect('admin/routes/index.php');
}

$routes = $pdo->query('SELECT * FROM routes ORDER BY id DESC')->fetchAll();
?>

<h3 class="fw-bold mb-3">Manage Routes</h3>

<form method="POST" class="card card-body shadow-sm mb-4">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small">Origin</label>
            <input type="text" name="origin" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small">Destination</label>
            <input type="text" name="destination" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Distance (km)</label>
            <input type="number" name="distance_km" class="form-control" min="1" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Duration</label>
            <input type="text" name="estimated_duration" class="form-control" placeholder="5h 30m" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Add Route</button>
        </div>
    </div>
</form>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>ID</th><th>Origin</th><th>Destination</th><th>Distance</th><th>Duration</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($routes as $r): ?>
                <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><?= e($r['origin']) ?></td>
                    <td><?= e($r['destination']) ?></td>
                    <td><?= (int)$r['distance_km'] ?> km</td>
                    <td><?= e($r['estimated_duration']) ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this route?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
