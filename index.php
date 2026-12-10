<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth_guard.php';

// Quick DB check: fetch seeded MindSync products
$stmt = $pdo->query("SELECT product_id, name, category, price FROM products WHERE is_active = 1");
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindSync — Short notes. Big marks.</title>
</head>
<body>
    <h1>MindSync Prototype (Starter Connected)</h1>
    <p>Database connected successfully. Seeded products loaded: <strong><?= count($products) ?></strong></p>

    <ul>
        <?php foreach ($products as $p): ?>
            <li>
                <?= e($p['name']) ?> (<?= e($p['category']) ?>) — RM <?= number_format((float)$p['price'], 2) ?>
            </li>
        <?php endforeach; ?>
    </ul>
</body>
</html>