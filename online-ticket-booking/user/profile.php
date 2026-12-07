<?php
$pageTitle = 'My Profile - TicketBook';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$userId = $_SESSION['user']['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $newPass = $_POST['new_password'] ?? '';

    if (strlen($name) < 2 || !valid_phone($phone)) {
        flash('danger', 'Please provide a valid name and phone number.');
    } else {
        if ($newPass !== '' && strlen($newPass) < 6) {
            flash('danger', 'New password must be at least 6 characters.');
            redirect('user/profile.php');
        }
        if ($newPass !== '') {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, password = ? WHERE id = ?');
            $stmt->execute([$name, $phone, password_hash($newPass, PASSWORD_DEFAULT), $userId]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $userId]);
        }
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['phone'] = $phone;
        flash('success', 'Profile updated successfully.');
    }
    redirect('user/profile.php');
}

$stmt = $pdo->prepare('SELECT name, email, phone, role, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="fw-bold mb-3">My Profile</h4>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= e($user['phone']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password <small class="text-muted">(leave blank to keep current)</small></label>
                        <input type="password" name="new_password" class="form-control" minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
