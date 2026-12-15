<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_role('member');
require_once __DIR__ . '/_layout.php';

$user = load_member($pdo);

$flashOk  = $_SESSION['flash_ok'] ?? null;
$flashErr = $_SESSION['flash_err'] ?? null;
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_sub') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_err'] = 'Invalid session token. Please try again.';
    } else {
        $next    = (string)($_POST['new_status'] ?? '');
        $current = $user['subscription_status'] ?? 'None';
        $allowed = [];
        if ($current === 'Active') { $allowed = ['Paused', 'Cancelled']; }
        if ($current === 'Paused') { $allowed = ['Active', 'Cancelled']; }

        if (in_array($next, $allowed, true)) {
            $upd = $pdo->prepare('UPDATE users SET subscription_status = ? WHERE user_id = ?');
            $upd->execute([$next, $user['user_id']]);
            $_SESSION['flash_ok'] = 'Subscription status updated to ' . $next . '.';
        }
    }
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total_orders,
            COALESCE(SUM(CASE WHEN payment_status != 'Cancelled' THEN total_amount ELSE 0 END), 0) AS total_spent
       FROM orders
      WHERE user_id = ?"
);
$stmt->execute([$user['user_id']]);
$stats = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT order_id, total_amount, payment_status, created_at
       FROM orders
      WHERE user_id = ?
      ORDER BY created_at DESC
      LIMIT 3'
);
$stmt->execute([$user['user_id']]);
$recent = $stmt->fetchAll();

member_header('Welcome, ' . $user['full_name'], 'dashboard');
?>
<?php if ($flashOk): ?><div class="alert ok"><?= e($flashOk) ?></div><?php endif; ?>
<?php if ($flashErr): ?><div class="alert error"><?= e($flashErr) ?></div><?php endif; ?>

<?php $sub = $user['subscription_status'] ?? 'None'; ?>
<div class="card">
    <h2>My Subscription</h2>
    <p>Status: <span class="badge <?= e($sub) ?>"><?= e($sub) ?></span></p>
    <?php if ($sub === 'Active'): ?>
        <form method="post" action="dashboard.php" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_sub">
            <input type="hidden" name="new_status" value="Paused">
            <button type="submit" class="btn-secondary">Pause Subscription</button>
        </form>
        <form method="post" action="dashboard.php" class="inline" onsubmit="return confirm('Cancel your monthly subscription?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_sub">
            <input type="hidden" name="new_status" value="Cancelled">
            <button type="submit" class="btn-danger">Cancel Subscription</button>
        </form>
    <?php elseif ($sub === 'Paused'): ?>
        <form method="post" action="dashboard.php" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_sub">
            <input type="hidden" name="new_status" value="Active">
            <button type="submit" class="primary">Resume Subscription</button>
        </form>
        <form method="post" action="dashboard.php" class="inline" onsubmit="return confirm('Cancel your monthly subscription?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_sub">
            <input type="hidden" name="new_status" value="Cancelled">
            <button type="submit" class="btn-danger">Cancel Subscription</button>
        </form>
    <?php else: ?>
        <p class="muted">No active monthly plan. <a href="../index.php#plans">Subscribe now</a>.</p>
    <?php endif; ?>
</div>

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