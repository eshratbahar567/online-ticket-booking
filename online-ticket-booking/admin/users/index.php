<?php
$pageTitle = 'Manage Users - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    verify_csrf();
    $targetId = (int)$_POST['user_id'];
    if ($targetId === (int)$_SESSION['user']['id']) {
        flash('warning', 'You cannot modify your own account here.');
    } elseif (isset($_POST['delete'])) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
        flash('info', 'User deleted.');
    } elseif (isset($_POST['role']) && in_array($_POST['role'], ['customer', 'admin'], true)) {
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$_POST['role'], $targetId]);
        flash('success', 'User role updated.');
    }
    redirect('admin/users/index.php');
}

$users = $pdo->query('SELECT id, name, email, phone, role, created_at FROM users ORDER BY id DESC')->fetchAll();
?>

<h3 class="fw-bold mb-3">Registered Users</h3>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['phone']) ?></td>
                    <td><span class="badge bg-<?= $u['role'] === 'admin' ? 'warning text-dark' : 'info' ?>"><?= e($u['role']) ?></span></td>
                    <td><?= e(substr($u['created_at'], 0, 10)) ?></td>
                    <td class="d-flex gap-1">
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user']['id']): ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'customer' : 'admin' ?>">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                    Make <?= $u['role'] === 'admin' ? 'Customer' : 'Admin' ?>
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                <input type="hidden" name="delete" value="1">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted small">Current Admin</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
