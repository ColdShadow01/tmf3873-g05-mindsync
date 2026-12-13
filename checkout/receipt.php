
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';

require_login('../auth/login.php');

$orderId = $_SESSION['last_order_id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$orderId || !$userId) {
    header('Location: ../index.php');
    exit;
}

// Retrieve order details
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

// Retrieve purchased items
$itemStmt = $pdo->prepare(
    'SELECT p.name, oi.quantity, oi.unit_price, oi.subtotal
     FROM order_items oi
     JOIN products p ON oi.product_id = p.product_id
     WHERE oi.order_id = ?'
);

$itemStmt->execute([$orderId]);
$items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

$subtotal = (float) $order['total_amount']
          - (float) $order['shipping_fee'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Receipt | MindSync</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7fc;
            color: #263247;
        }

        header {
            background: white;
            padding: 20px 8%;
            border-bottom: 1px solid #e5e7eb;
        }

        header a {
            color: #2563eb;
            font-size: 24px;
            font-weight: bold;
            text-decoration: none;
        }

        .receipt {
            max-width: 700px;
            margin: 45px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .success {
            text-align: center;
            padding: 15px 0 25px;
            border-bottom: 1px solid #e5e7eb;
        }

        .success h1 {
            color: #21865b;
            font-size: 26px;
        }

        .success p {
            color: #718096;
            font-size: 14px;
        }

        h2 {
            color: #173b68;
            font-size: 18px;
            margin-top: 28px;
        }

        .detail {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid #edf0f5;
            font-size: 14px;
        }

        .item {
            padding: 12px 0;
            border-bottom: 1px solid #edf0f5;
        }

        .muted {
            color: #718096;
            font-size: 13px;
        }

        .total {
            color: #2563eb;
            font-size: 19px;
            font-weight: bold;
            border-top: 2px solid #e5e7eb;
            border-bottom: none;
            margin-top: 12px;
            padding-top: 18px;
        }

        .address {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            font-size: 14px;
            line-height: 1.6;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        button, .home-button {
            flex: 1;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: white;
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
        }

        .home-button {
            background: #e8edf3;
            color: #263247;
        }

        button:hover {
            background: #1d4ed8;
        }

        @media (max-width: 600px) {
            .receipt {
                margin: 20px 15px;
                padding: 22px;
            }

            .actions {
                flex-direction: column;
            }
        }

        @media print {
            body {
                background: white;
            }

            header, .actions {
                display: none;
            }

            .receipt {
                margin: 0;
                max-width: 100%;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>

<header>
    <a href="../index.php">MindSync.</a>
</header>

<main class="receipt">

    <div class="success">
        <h1>✓ Payment Successful!</h1>
        <p>Thank you for choosing MindSync.</p>
        <p>Your order has been recorded successfully.</p>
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

    <h2>Delivery Address</h2>

    <div class="address">
        <?= nl2br(e($order['shipping_address'])) ?>
    </div>

    <h2>Payment Summary</h2>

    <div class="detail">
        <span>Subtotal</span>
        <strong>RM <?= number_format($subtotal, 2) ?></strong>
    </div>

    <div class="detail">
        <span>Shipping Fee</span>
        <strong>
            RM <?= number_format((float) $order['shipping_fee'], 2) ?>
        </strong>
    </div>

    <div class="detail total">
        <span>Total Paid</span>
        <span>
            RM <?= number_format((float) $order['total_amount'], 2) ?>
        </span>
    </div>

    <div class="actions">
        <button onclick="window.print()">
            Print / Save PDF
        </button>

        <a href="../index.php" class="home-button">
            Back to Home
        </a>
    </div>

</main>

</body>
</html>
