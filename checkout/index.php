<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';

require_login('../auth/login.php');
$addrStmt = $pdo->prepare('SELECT shipping_address FROM users WHERE user_id = ?');
$addrStmt->execute([$_SESSION['user_id']]);
$savedAddress = (string)($addrStmt->fetchColumn() ?: '');
$cart = $_SESSION['cart'] ?? [];

if (empty($cart) || !is_array($cart)) {
    header('Location: ../index.php');
    exit;
}

// Get cart products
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
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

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
        'quantity' => $quantity,
        'line_total' => $lineTotal
    ];
}

if (empty($items)) {
    header('Location: ../index.php');
    exit;
}

// Calculate shipping fee
// Single Pack: RM6 temporary fee for one pack
// Single Pack: Free shipping for 2 or more packs
// Monthly Plan: Shipping included
// Bulk Plan: One consolidated delivery

$shippingFee = 0.00;

if ($singlePackCount === 1) {
    $shippingFee = 6.00;
}

$totalAmount = $subtotal + $shippingFee;

// Shipping message
if ($singlePackCount === 1) {
    $shippingMessage = 'RM6 shipping is a temporary prototype rate.';
} elseif ($singlePackCount >= 2) {
    $shippingMessage = 'You qualify for free shipping!';
} else {
    $shippingMessage = 'Shipping is included in your plan.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Checkout | MindSync</title>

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

        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        h1, h2 {
            color: #173b68;
        }

        h1 {
            margin-bottom: 8px;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 30px;
        }

        .checkout {
            display: grid;
            grid-template-columns: 1.3fr 1fr;
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        h2 {
            font-size: 19px;
            margin-top: 0;
        }

        label {
            display: block;
            margin: 15px 0 8px;
            font-weight: bold;
            font-size: 14px;
        }

        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            font-family: inherit;
            resize: vertical;
        }

        .payment {
            margin: 15px 0;
            font-size: 14px;
        }

        .payment input {
            margin-right: 8px;
        }

        .item, .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid #edf0f5;
        }

        .muted {
            color: #718096;
            font-size: 13px;
        }

        .total {
            font-size: 19px;
            font-weight: bold;
            color: #2563eb;
            border-bottom: none;
            margin-top: 10px;
        }

        .notice {
            background: #eff6ff;
            color: #1d4ed8;
            padding: 12px;
            border-radius: 7px;
            font-size: 13px;
            margin-top: 15px;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 20px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .back {
            display: inline-block;
            color: #2563eb;
            text-decoration: none;
            margin-bottom: 20px;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #718096;
            font-size: 13px;
        }

        @media (max-width: 700px) {
            .checkout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<header>
    <a href="../index.php">MindSync.</a>
</header>

<main class="container">

    <a href="../index.php" class="back">← Back to shopping</a>

    <h1>Checkout</h1>
    <p class="subtitle">Review your order and complete your payment.</p>

    <form method="POST" action="process.php">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="checkout">

            <!-- Customer and payment details -->
            <div>

                <section class="card">
                    <h2>Delivery Information</h2>

                    <label for="shipping_address">
                        Delivery Address
                    </label>

                    <textarea
                        id="shipping_address"
                        name="shipping_address"
                        rows="4"
                        required
                        placeholder="Enter your delivery address"
                    ><?= e($savedAddress) ?></textarea>
                </section>

                <section class="card">
                    <h2>Payment Method</h2>

                    <label class="payment">
                        <input
                            type="radio"
                            name="payment_method"
                            value="FPX"
                            required
                        >
                        FPX Online Banking
                    </label>

                    <label class="payment">
                        <input
                            type="radio"
                            name="payment_method"
                            value="E-Wallet"
                        >
                        E-Wallet
                    </label>

                    <label class="payment">
                        <input
                            type="radio"
                            name="payment_method"
                            value="Card"
                        >
                        Debit / Credit Card
                    </label>

                    <p class="muted">
                        This is a dummy payment simulation.
                        No actual money will be deducted.
                    </p>
                </section>

            </div>

            <!-- Order summary -->
            <div>

                <section class="card">
                    <h2>Order Summary</h2>

                    <?php foreach ($items as $item): ?>
                        <div class="item">
                            <div>
                                <strong>
                                    <?= e($item['name']) ?>
                                </strong>

                                <p class="muted">
                                    <?= e($item['category']) ?>
                                    × <?= (int) $item['quantity'] ?>
                                </p>
                            </div>

                            <strong>
                                RM <?= number_format($item['line_total'], 2) ?>
                            </strong>
                        </div>
                    <?php endforeach; ?>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong>
                            RM <?= number_format($subtotal, 2) ?>
                        </strong>
                    </div>

                    <div class="summary-row">
                        <span>Shipping</span>
                        <strong>
                            <?= $shippingFee == 0
                                ? 'Included / Free'
                                : 'RM ' . number_format($shippingFee, 2) ?>
                        </strong>
                    </div>

                    <div class="summary-row total">
                        <span>Total</span>
                        <span>
                            RM <?= number_format($totalAmount, 2) ?>
                        </span>
                    </div>

                    <div class="notice">
                        <?= e($shippingMessage) ?>
                    </div>

                    <button type="submit">
                        Complete Payment
                    </button>

                </section>

            </div>

        </div>
    </form>

</main>

<footer>
    © <?= date('Y') ?> MindSync. Short notes. Big marks.
</footer>

</body>
</html>