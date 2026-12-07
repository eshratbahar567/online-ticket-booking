<?php
$pageTitle = 'Manage Payments - Admin';
require_once __DIR__ . '/../../includes/header.php';
requireAdmin();
require_once __DIR__ . '/../../includes/admin_nav.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['refund_id'])) {
    verify_csrf();
    $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE id = ?")->execute([(int)$_POST['refund_id']]);
    flash('info', 'Payment marked as refunded.');
    redirect('admin/payments/index.php');
}

$payments = $pdo->query("
    SELECT p.*, u.name AS customer_name, bk.booking_ref
    FROM payments p
    JOIN users u ON u.id = p.user_id
    JOIN bookings bk ON bk.id = p.booking_id
    ORDER BY p.paid_at DESC
")->fetchAll();
?>

<h3 class="fw-bold mb-3">Payment Transactions</h3>

<div class="table-responsive bg-white rounded shadow-sm p-3">
    <table class="table table-hover align-middle mb-0">
        <thead><tr><th>Txn ID</th><th>Booking</th><th>Customer</th><th>Method</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><code><?= e($p['transaction_id']) ?></code></td>
                    <td><?= e($p['booking_ref']) ?></td>
                    <td><?= e($p['customer_name']) ?></td>
                    <td><?= e($p['payment_method']) ?></td>
                    <td>&#2547;<?= number_format((float)$p['amount'], 2) ?></td>
                    <td>
                        <span class="badge bg-<?= $p['status'] === 'paid' ? 'success' : 'secondary' ?> text-uppercase">
                            <?= e($p['status']) ?>
                        </span>
                    </td>
                    <td><?= e($p['paid_at']) ?></td>
                    <td>
                        <?php if ($p['status'] === 'paid'): ?>
                            <form method="POST" onsubmit="return confirm('Mark payment as refunded?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="refund_id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-warning">Refund</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
