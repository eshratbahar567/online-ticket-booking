<?php
$pageTitle = 'Manage Trains - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM trains WHERE id = ?')->execute([(int)$_POST['delete_id']]);
        flash('info', 'Train deleted.');
    } else {
        $name = trim($_POST['train_name'] ?? '');
        $number = trim($_POST['train_number'] ?? '');
        $class = $_POST['train_class'] ?? 'AC Chair';
        $seats = (int)($_POST['total_seats'] ?? 40);
        try {
            $pdo->prepare('INSERT INTO trains (train_name, train_number, train_class, total_seats) VALUES (?, ?, ?, ?)')
                ->execute([$name, $number, $class, $seats]);
            flash('success', 'Train added.');
        } catch (PDOException $e) {
            flash('danger', 'Could not add train (number may already exist).');
        }
    }
    redirect('admin/trains/index.php');
}

$trains = $pdo->query('SELECT * FROM trains ORDER BY id DESC')->fetchAll();
?>

<h3 class="fw-bold mb-3">Manage Trains</h3>

<form method="POST" class="card card-body shadow-sm mb-4">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small">Train Name</label>
            <input type="text" name="train_name" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label small">Train Number</label>
            <input type="text" name="train_number" class="form-control" placeholder="TRN-799" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Class</label>
            <select name="train_class" class="form-select">
                <option value="AC Chair">AC Chair</option>
                <option value="First Class">First Class</option>
                <option value="Sleeper">Sleeper</option>
                <option value="Shovon">Shovon</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">Total Seats</label>
            <input type="number" name="total_seats" class="form-control" min="8" max="100" value="40" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Add Train</button>
        </div>
    </div>
</form>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>ID</th><th>Train Name</th><th>Number</th><th>Class</th><th>Seats</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($trains as $t): ?>
                <tr>
                    <td><?= (int)$t['id'] ?></td>
                    <td><?= e($t['train_name']) ?></td>
                    <td><code><?= e($t['train_number']) ?></code></td>
                    <td><?= e($t['train_class']) ?></td>
                    <td><?= (int)$t['total_seats'] ?></td>
                    <td>
                        <form method="POST" onsubmit="return confirm('Delete this train?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="delete_id" value="<?= (int)$t['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
