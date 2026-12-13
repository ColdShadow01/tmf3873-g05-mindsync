<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_role('member');
require_once __DIR__ . '/_layout.php';

$user = load_member($pdo);

$stmt = $pdo->prepare('SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_amount),0) AS total_spent FROM orders WHERE user_id = ?');
$stmt->execute([$user['user_id']]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare('SELECT order_id, total_amount, payment_status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 3');
$stmt->execute([$user['user_id']]);
$recent = $stmt->fetchAll();

member_header('Welcome, ' . $user['full_name'], 'dashboard');
?>
<div class="grid">
    <div class="card"><div class="muted">Orders placed</div><div class="stat"><?= (int)$stats['total_orders'] ?></div></div>
    <div class="card"><div class="muted">Total spent</div><div class="stat">RM <?= number_format((float)$stats['total_spent'], 2) ?></div></div>
    <div class="card"><div class="muted">Level</div><div class="stat"><?= e($user['form_level']) ?></div></div>
</div>

<div class="card">
    <h2>Recent orders</h2>
    <?php if (!$recent): ?>
        <p class="muted">You have no orders yet. <a href="../index.php">Browse MindSync packs</a>.</p>
    <?php else: ?>
        <table>
            <tr><th>Order #</th><th>Date</th><th>Total</th><th>Status</th></tr>
            <?php foreach ($recent as $o): ?>
                <tr>
                    <td>#<?= (int)$o['order_id'] ?></td>
                    <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                    <td>RM <?= number_format((float)$o['total_amount'], 2) ?></td>
                    <td><span class="badge <?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <p><a href="orders.php">View all orders</a></p>
    <?php endif; ?>
</div>
<?php member_footer();
