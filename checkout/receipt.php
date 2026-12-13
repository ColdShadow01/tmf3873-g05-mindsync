
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';

require_login('../auth/login.php');

// Only allow access to the most recently completed order.
$orderId = $_SESSION['last_order_id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$orderId || !$userId) {
    header('Location: ../index.php');
    exit;
}

// Retrieve order belonging to the logged-in user.
$orderStmt = $pdo->prepare(
    'SELECT order_id, total_amount, shipping_fee,
            payment_method, payment_status,
            shipping_address, created_at
     FROM orders
     WHERE order_id = ? AND user_id = ?'
);

$orderStmt->execute([$orderId, $userId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: ../index.php');
    exit;
}

// Retrieve purchased items.
$itemStmt = $pdo->prepare(
    'SELECT p.name, oi.quantity, oi.unit_price, oi.subtotal
     FROM order_items oi
     JOIN products p ON oi.product_id = p.product_id
     WHERE oi.order_id = ?'
);

$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate subtotal from order total and shipping.
$subtotal = (float) $order['total_amount']
          - (float) $order['shipping_fee'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Order Receipt - MindSync</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #263247;
        }

        .receipt {
            max-width: 700px;
            margin: auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        .success {
            text-align: center;
            margin-bottom: 30px;
        }

        .success h1 {
            color: #21865b;
        }

        .success p {
            color: #718096;
        }

        h2 {
            color: #173b68;
            font-size: 19px;
            margin-top: 25px;
        }

        .detail {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #edf0f4;
        }

        .item {
            padding: 12px 0;
            border-bottom: 1px solid #edf0f4;
        }

        .muted {
            color: #718096;
            font-size: 14px;
        }

        .total {
            font-size: 20px;
            font-weight: bold;
            color: #173b68;
            border-top: 2px solid #173b68;
            padding-top: 18px;
            margin-top: 15px;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .actions button,
        .actions a {
            flex: 1;
            padding: 13px;
            text-align: center;
            border: none;
            border-radius: 7px;
            background: #1769aa;
            color: white;
            text-decoration: none;
            font-size: 15px;
            cursor: pointer;
        }

        .actions a {
            background: #e8edf3;
            color: #263247;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .receipt {
                box-shadow: none;
                max-width: 100%;
            }

            .actions {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="receipt">

    <div class="success">
        <h1>✓ Payment Successful!</h1>
        <p>Thank you for your purchase from MindSync.</p>
    </div>

    <h2>Order Information</h2>

    <div class="detail">
        <span>Order ID</span>
        <strong>#<?= e((string) $order['order_id']) ?></strong>
    </div>

    <div class="detail">
        <span>Order Date</span>
        <strong><?= e($order['created_at']) ?></strong>
    </div>

    <div class="detail">
        <span>Payment Method</span>
        <strong><?= e($order['payment_method']) ?></strong>
    </div>

    <div class="detail">
        <span>Payment Status</span>
        <strong><?= e($order['payment_status']) ?></strong>
    </div>

    <h2>Purchased Items</h2>

    <?php foreach ($items as $item): ?>
        <div class="item">
            <strong><?= e($item['name']) ?></strong>

            <div class="detail">
                <span class="muted">
                    RM <?= number_format((float) $item['unit_price'], 2) ?>
                    × <?= (int) $item['quantity'] ?>
                </span>

                <strong>
                    RM <?= number_format((float) $item['subtotal'], 2) ?>
                </strong>
            </div>
        </div>
    <?php endforeach; ?>

    <h2>Delivery Information</h2>

    <p><?= nl2br(e($order['shipping_address'])) ?></p>

    <h2>Payment Summary</h2>

    <div class="detail">
        <span>Subtotal</span>
        <strong>RM <?= number_format($subtotal, 2) ?></strong>
    </div>

    <div class="detail">
        <span>Shipping Fee</span>
        <strong>RM <?= number_format((float) $order['shipping_fee'], 2) ?></strong>
    </div>

    <div class="detail total">
        <span>Total Paid</span>
        <span>RM <?= number_format((float) $order['total_amount'], 2) ?></span>
    </div>

    <div class="actions">
        <button onclick="window.print()">Print / Save PDF</button>
        <a href="../index.php">Back to Home</a>
    </div>

</div>

</body>
</html>
