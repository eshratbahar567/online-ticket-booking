<?php
$pageTitle = 'Manage Buses - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM buses WHERE id = ?')->execute([(int)$_POST['delete_id']]);
        flash('info', 'Bus deleted.');
    } else {
        $name = trim($_POST['bus_name'] ?? '');
        $number = trim($_POST['bus_number'] ?? '');
        $type = $_POST['bus_type'] ?? 'AC';
        $seats = (int)($_POST['total_seats'] ?? 40);
        try {
            $pdo->prepare('INSERT INTO buses (bus_name, bus_number, bus_type, total_seats) VALUES (?, ?, ?, ?)')
                ->execute([$name, $number, $type, $seats]);
            flash('success', 'Bus added.');
        } catch (PDOException $e) {
            flash('danger', 'Could not add bus (number may already exist).');
        }
    }
    redirect('admin/buses/index.php');
}

$buses = $pdo->query('SELECT * FROM buses ORDER BY id DESC')->fetchAll();
?>

<h3 class="fw-bold mb-3">Manage Buses</h3>

<form method="POST" class="card card-body shadow-sm mb-4">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small">Bus Name</label>
            <input type="text" name="bus_name" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small">Bus Number</label>
            <input type="text" name="bus_number" class="form-control" placeholder="DHK-B-404" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Type</label>
            <select name="bus_type" class="form-select">
                <option value="AC">AC</option>
                <option value="Non-AC">Non-AC</option>
                <option value="Sleeper">Sleeper</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Total Seats</label>
            <input type="number" name="total_seats" class="form-control" min="8" max="60" value="32" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Add Bus</button>
        </div>
    </div>
</form>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>ID</th><th>Bus Name</th><th>Number</th><th>Type</th><th>Seats</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($buses as $b): ?>
                <tr>
                    <td><?= (int)$b['id'] ?></td>
                    <td><?= e($b['bus_name']) ?></td>
                    <td><code><?= e($b['bus_number']) ?></code></td>
                    <td><?= e($b['bus_type']) ?></td>
                    <td><?= (int)$b['total_seats'] ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this bus?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="delete_id" value="<?= (int)$b['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
