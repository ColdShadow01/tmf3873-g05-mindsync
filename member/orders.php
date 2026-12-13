<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_role('member');
require_once __DIR__ . '/_layout.php';

// Orders are always scoped to the logged-in user (prevents viewing others' orders)
$stmt = $pdo->prepare('SELECT order_id, total_amount, shipping_fee, payment_method, payment_status, created_at
                       FROM orders WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

// Optional detail view: ?id=123 (must belong to this user)
$detail = null; $items = [];
$view_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($view_id) {
    $s = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
    $s->execute([$view_id, $_SESSION['user_id']]);
    $detail = $s->fetch() ?: null;
    if ($detail) {
        $s = $pdo->prepare('SELECT p.name, oi.quantity, oi.unit_price, oi.subtotal
                            FROM order_items oi JOIN products p ON p.product_id = oi.product_id
                            WHERE oi.order_id = ?');
        $s->execute([$view_id]);
        $items = $s->fetchAll();
    }
}

member_header('My Orders', 'orders');
?>
<?php if ($detail): ?>
<div class="card">
    <h2>Order #<?= (int)$detail['order_id'] ?></h2>
    <p class="muted"><?= e(date('d M Y, H:i', strtotime($detail['created_at']))) ?> · <?= e($detail['payment_method']) ?> ·
        <span class="badge <?= e($detail['payment_status']) ?>"><?= e($detail['payment_status']) ?></span></p>
    <table>
        <tr><th>Item</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr>
        <?php foreach ($items as $it): ?>
            <tr><td><?= e($it['name']) ?></td><td><?= (int)$it['quantity'] ?></td>
                <td>RM <?= number_format((float)$it['unit_price'], 2) ?></td>
                <td>RM <?= number_format((float)$it['subtotal'], 2) ?></td></tr>
        <?php endforeach; ?>
    </table>
    <p>Shipping: RM <?= number_format((float)$detail['shipping_fee'], 2) ?><br>
       <strong>Total: RM <?= number_format((float)$detail['total_amount'], 2) ?></strong></p>
    <p class="muted">Ship to: <?= nl2br(e($detail['shipping_address'])) ?></p>
    <p><a href="orders.php">&larr; Back to all orders</a></p>
</div>
<?php elseif ($view_id): ?>
    <div class="alert error">Order not found.</div>
<?php endif; ?>

<?php if (!$orders): ?>
    <div class="card"><p class="muted">No orders yet. <a href="../index.php">Browse MindSync packs</a>.</p></div>
<?php else: ?>
    <table>
        <tr><th>Order #</th><th>Date</th><th>Payment</th><th>Total</th><th>Status</th><th></th></tr>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td>#<?= (int)$o['order_id'] ?></td>
                <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                <td><?= e($o['payment_method']) ?></td>
                <td>RM <?= number_format((float)$o['total_amount'], 2) ?></td>
                <td><span class="badge <?= e($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span></td>
                <td><a href="orders.php?id=<?= (int)$o['order_id'] ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
<?php member_footer();
