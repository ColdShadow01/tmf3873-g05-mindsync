<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/mailer.php';

require_login('../auth/login.php');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Verify CSRF token
if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    die('Invalid request. Please refresh the page and try again.');
}

// Check cart
$cart = $_SESSION['cart'] ?? [];

if (empty($cart)) {
    header('Location: index.php');
    exit;
}

// Get user ID
$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    header('Location: ../auth/login.php');
    exit;
}

// Retrieve customer details for email notification
$userStmt = $pdo->prepare(
    "SELECT full_name, email
     FROM users
     WHERE user_id = ?"
);

$userStmt->execute([$userId]);
$customer = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die('Customer information could not be found.');
}

// Get checkout details
$paymentMethod = $_POST['payment_method'] ?? '';
$shippingAddress = trim($_POST['shipping_address'] ?? '');

$allowedMethods = ['FPX', 'E-Wallet', 'Card'];

if (!in_array($paymentMethod, $allowedMethods, true)) {
    die('Invalid payment method.');
}

if ($shippingAddress === '') {
    die('Please provide a shipping address.');
}

try {
    $pdo->beginTransaction();

    // Recalculate order using current database prices
    $subtotal = 0;
    $singlePackCount = 0;
    $hasMonthlyPlan = false;
    $orderItems = [];

    $stmt = $pdo->prepare(
        "SELECT product_id, name, category, price
         FROM products
         WHERE product_id = ? AND is_active = 1"
    );

    foreach ($cart as $productId => $quantity) {
        $productId = filter_var($productId, FILTER_VALIDATE_INT);
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

        if (!$productId || !$quantity || $quantity < 1) {
            throw new Exception('Invalid cart item.');
        }

        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            throw new Exception('A product in your cart is unavailable.');
        }

        $unitPrice = (float) $product['price'];
        $itemSubtotal = $unitPrice * $quantity;

        $subtotal += $itemSubtotal;

        // Count single packs only
        if ($product['category'] === 'Single Pack') {
            $singlePackCount += $quantity;
        }
        if ($product['category'] === 'Monthly Plan') {
            $hasMonthlyPlan = true;
        }

        $orderItems[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => $itemSubtotal
        ];
    }

    // Calculate shipping fee
    // Single Pack: RM6 temporary fee for fewer than 2 packs
    // Single Pack: Free shipping for 2 or more packs
    // Monthly Plan: Shipping included
    // Bulk Plan: One consolidated delivery

    $shippingFee = 0.00;

    if ($singlePackCount === 1) {
        $shippingFee = 6.00;
    }

    // Calculate final amount
    $totalAmount = $subtotal + $shippingFee;

    // Dummy payment simulation
    // No actual money will be deducted
    $paymentStatus = 'Paid';

    // Insert order
    $orderStmt = $pdo->prepare(
        "INSERT INTO orders
        (user_id, total_amount, shipping_fee, payment_method,
         payment_status, shipping_address)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    $orderStmt->execute([
        $userId,
        $totalAmount,
        $shippingFee,
        $paymentMethod,
        $paymentStatus,
        $shippingAddress
    ]);

    $orderId = $pdo->lastInsertId();

    // Insert order items
    $itemStmt = $pdo->prepare(
        "INSERT INTO order_items
        (order_id, product_id, quantity, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?)"
    );

    foreach ($orderItems as $item) {
        $itemStmt->execute([
            $orderId,
            $item['product_id'],
            $item['quantity'],
            $item['unit_price'],
            $item['subtotal']
        ]);
    }

    if ($hasMonthlyPlan) {
        $subStmt = $pdo->prepare("UPDATE users SET subscription_status = 'Active' WHERE user_id = ?");
        $subStmt->execute([$userId]);
    }

    // Save order to database
    $pdo->commit();

    // Clear cart after successful order
    unset($_SESSION['cart']);

    // Save order ID for receipt page
    $_SESSION['last_order_id'] = $orderId;

    // Send order confirmation email
    $emailSent = sendMindSyncEmail(
        $customer['email'],
        $customer['full_name'],
        'MindSync - Order Confirmation #' . $orderId,
        "
        <h2>Thank you for your order, " . e($customer['full_name']) . "!</h2>
        <p>Your payment has been recorded successfully.</p>
        <p><strong>Order ID:</strong> #" . (int) $orderId . "</p>
        <p><strong>Total Paid:</strong> RM " . number_format($totalAmount, 2) . "</p>
        <p><strong>Payment Method:</strong> " . e($paymentMethod) . "</p>
        <p>Thank you for choosing MindSync!</p>
        "
    );

    if (!$emailSent) {
        error_log('Order confirmation email failed for order #' . $orderId);
    }

    // Redirect to receipt
    header('Location: receipt.php');
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Checkout error: ' . $e->getMessage());

    die('Unable to process your order. Please check your cart and try again.');
}