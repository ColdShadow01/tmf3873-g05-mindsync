
<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';

// Only logged-in members can checkout.
require_login('../auth/login.php');

// Make sure the cart exists.
$cart = $_SESSION['cart'] ?? [];

if (empty($cart) || !is_array($cart)) {
    header('Location: ../index.php');
    exit;
}

// Get products from database using trusted product IDs.
$items = [];
$subtotal = 0;
$singlePackCount = 0;

$stmt = $pdo->prepare(
    'SELECT product_id, name, category, price
     FROM products
     WHERE product_id = ? AND is_active = 1'
);

foreach ($cart as $productId => $quantity) {
    $productId = (int) $productId;
    $quantity = (int) $quantity;

    if ($productId <= 0 || $quantity <= 0) {
        continue;
    }

    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        continue;
    }

    $lineTotal = (float) $product['price'] * $quantity;
    $subtotal += $lineTotal;

    if ($product['category'] === 'Single Pack') {
        $singlePackCount += $quantity;
    }

    $items[] = [
        'name' => $product['name'],
        'category' => $product['category'],
        'price' => (float) $product['price'],
        'quantity' => $quantity,
        'line_total' => $lineTotal
    ];
}

if (empty($items)) {
    header('Location: ../index.php');
    exit;
}

// Business rule: free shipping for 2 or more single packs.
// Exact one-pack shipping fee is pending confirmation from the group.
$freeShipping = $singlePackCount >= 2;
$shippingFee = $freeShipping ? 0.00 : 6.00; // Temporary placeholder; do not treat as the final rate.
$totalAmount = $subtotal + $shippingFee;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - MindSync</title>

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

        .container {
            max-width: 850px;
            margin: auto;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            color: #173b68;
            margin-bottom: 5px;
        }

        .card {
            background: white;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        h2 {
            margin-top: 0;
            color: #173b68;
            font-size: 20px;
        }

        .item {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #e8edf3;
        }

        .muted {
            color: #718096;
            font-size: 14px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
        }

        .total {
            font-size: 20px;
            font-weight: bold;
            color: #173b68;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }

        .notice {
            background: #eaf4ff;
            color: #174b7a;
            padding: 13px;
            border-radius: 8px;
            margin-top: 15px;
            font-size: 14px;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
        }

        textarea, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5e0;
            border-radius: 7px;
            font: inherit;
        }

        button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 8px;
            background: #1769aa;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #105486;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            color: #1769aa;
            text-decoration: none;
        }
    </style>
</head>

<body>
<div class="container">

    <a class="back" href="../index.php">← Back to MindSync</a>

    <div class="header">
        <h1>Checkout</h1>
        <p class="muted">Review your order before completing payment.</p>
    </div>

    <section class="card">
        <h2>Order Summary</h2>

        <?php foreach ($items as $item): ?>
            <div class="item">
                <div>
                    <strong><?= e($item['name']) ?></strong>
                    <p class="muted">
                        <?= e($item['category']) ?> ×
                        <?= (int) $item['quantity'] ?>
                    </p>
                </div>

                <strong>
                    RM <?= number_format($item['line_total'], 2) ?>
                </strong>
            </div>
        <?php endforeach; ?>

        <div class="summary-row">
            <span>Subtotal</span>
            <strong>RM <?= number_format($subtotal, 2) ?></strong>
        </div>

        <div class="summary-row">
            <span>Shipping</span>
            <strong>
                <?php if ($freeShipping): ?>
                    Free
                <?php else: ?>
                    To be confirmed
                <?php endif; ?>
            </strong>
        </div>

        <?php if ($freeShipping): ?>
            <div class="notice">
                Congratulations! Your order qualifies for free shipping.
            </div>
        <?php else: ?>
            <div class="notice">
                The applicable shipping fee for this order must be confirmed
                before payment can be completed.
            </div>
        <?php endif; ?>

        <div class="summary-row total">
            <span>Subtotal before shipping</span>
            <span>RM <?= number_format($subtotal, 2) ?></span>
        </div>
    </section>

    <section class="card">
        <h2>Payment Details</h2>

        <form method="post" action="process.php">
            <input type="hidden" name="csrf_token"
                   value="<?= e(csrf_token()) ?>">

            <label for="shipping_address">Delivery Address</label>
            <textarea id="shipping_address"
                      name="shipping_address"
                      rows="4"
                      required
                      placeholder="Enter your full delivery address"></textarea>

            <label for="payment_method">Payment Method</label>
            <select id="payment_method" name="payment_method" required>
                <option value="">Select payment method</option>
                <option value="FPX">FPX Online Banking</option>
                <option value="E-Wallet">E-Wallet</option>
                <option value="Card">Debit / Credit Card</option>
            </select>

            <button type="submit" disabled>
                Complete Payment
            </button>

            <p class="muted">
                Payment will be enabled after the applicable shipping fee
                has been confirmed.
            </p>
        </form>
    </section>

</div>
</body>
</html>
