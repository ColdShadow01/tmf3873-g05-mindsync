<?php
// Admin analytics dashboard (branch: feature/admin-analytics, folder: admin/)
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/db.php';

require_role('admin');   // members and visitors never reach the queries below

// ---------- helpers ----------
function run(PDO $pdo, string $sql, array $params = []): array {
    $stmt = $pdo->prepare($sql);          // every query is a prepared statement
    $stmt->execute($params);
    return $stmt->fetchAll();
}
function one(PDO $pdo, string $sql, array $params = []) {
    $row = run($pdo, $sql, $params)[0] ?? [];
    return $row ? array_values($row)[0] : 0;
}
function rm($amount): string { return 'RM ' . number_format((float)$amount, 2); }
function pct($value, $max): int { return $max > 0 ? (int)round(($value / $max) * 100) : 0; }

// ---------- data ----------
try {
    $sales    = (float) one($pdo, "SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status = ?", ['Paid']);
    $orders   = (int)   one($pdo, "SELECT COUNT(*) FROM orders WHERE payment_status = ?", ['Paid']);
    $pending  = (int)   one($pdo, "SELECT COUNT(*) FROM orders WHERE payment_status = ?", ['Pending']);
    $members  = (int)   one($pdo, "SELECT COUNT(*) FROM users WHERE role = ?", ['member']);
    $average  = $orders > 0 ? $sales / $orders : 0;

    // revenue by plan type (all three always shown, even at 0)
    $byCategory = ['Monthly Plan' => ['revenue' => 0, 'units' => 0],
                   'Single Pack'  => ['revenue' => 0, 'units' => 0],
                   'Bulk Plan'    => ['revenue' => 0, 'units' => 0]];
    foreach (run($pdo,
        "SELECT p.category, SUM(oi.subtotal) AS revenue, SUM(oi.quantity) AS units
           FROM order_items oi
           JOIN orders o   ON o.order_id = oi.order_id
           JOIN products p ON p.product_id = oi.product_id
          WHERE o.payment_status = ?
          GROUP BY p.category", ['Paid']) as $r) {
        $byCategory[$r['category']] = ['revenue' => (float)$r['revenue'], 'units' => (int)$r['units']];
    }

    $topProducts = run($pdo,
        "SELECT p.name, p.category, SUM(oi.quantity) AS units, SUM(oi.subtotal) AS revenue
           FROM order_items oi
           JOIN orders o   ON o.order_id = oi.order_id
           JOIN products p ON p.product_id = oi.product_id
          WHERE o.payment_status = ?
          GROUP BY p.product_id, p.name, p.category
          ORDER BY revenue DESC, units DESC
          LIMIT 5", ['Paid']);

    // last 6 months of paid sales (missing months show as 0)
    $monthly = [];
    for ($i = 5; $i >= 0; $i--) { $monthly[date('Y-m', strtotime("first day of -$i month"))] = 0.0; }
    foreach (run($pdo,
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, SUM(total_amount) AS total
           FROM orders
          WHERE payment_status = ? AND created_at >= ?
          GROUP BY ym", ['Paid', date('Y-m-01', strtotime('first day of -5 month'))]) as $r) {
        if (isset($monthly[$r['ym']])) { $monthly[$r['ym']] = (float)$r['total']; }
    }

    $methods = run($pdo,
        "SELECT payment_method, COUNT(*) AS n FROM orders WHERE payment_status = ?
          GROUP BY payment_method ORDER BY n DESC", ['Paid']);

    $recent = run($pdo,
        "SELECT o.order_id, u.full_name, o.total_amount, o.payment_method, o.payment_status, o.created_at
           FROM orders o JOIN users u ON u.user_id = o.user_id
          ORDER BY o.created_at DESC, o.order_id DESC
          LIMIT 10");
} catch (PDOException $ex) {
    error_log('Admin analytics: ' . $ex->getMessage());
    http_response_code(500);
    die('Could not load the analytics. Please try again later.');
}

$maxCategory = max(array_column($byCategory, 'revenue'));
$maxMonth    = max($monthly);
$maxMethod   = $methods ? max(array_column($methods, 'n')) : 0;
$maxTop      = $topProducts ? max(array_column($topProducts, 'revenue')) : 0;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Analytics | MindSync</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Rubik:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" href="img/logo-icon.png">
  <link rel="stylesheet" href="admin.css">
  <!-- set the saved theme before the page paints, so there is no light flash in dark mode -->
  <script>
    try {
      var saved = localStorage.getItem('mindsync-theme');
      var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-theme', theme);
    } catch (e) {}
  </script>
  <script src="admin.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="../index.php" aria-label="MindSync home">
        <img class="logo-icon" src="img/logo-icon.png" alt="" width="34" height="34">
        <img class="logo-word logo-light" src="img/logo-word-light.png" alt="MindSync" height="26">
        <img class="logo-word logo-dark" src="img/logo-word-dark.png" alt="MindSync" height="26">
        <span class="plan-tag">Admin</span>
      </a>
      <div class="header-actions">
        <button type="button" class="icon-button theme-toggle" data-theme-toggle aria-label="Switch between light and dark mode">
          <svg class="icon icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
          <svg class="icon icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        </button>
        <a class="btn btn-secondary" href="../index.php">View site</a>
      </div>
    </div>
  </header>

  <main id="main" class="container page">
    <p class="mini-title">Dashboard</p>
    <h1>Admin <span class="text-blue">analytics</span></h1>
    <p class="lead">Sales figures count <strong>paid</strong> orders only and include shipping.</p>

    <section class="kpis" aria-label="Key numbers">
      <div class="card"><span class="mini-title">Total sales</span><strong class="big"><?= e(rm($sales)) ?></strong></div>
      <div class="card"><span class="mini-title">Paid orders</span><strong class="big"><?= e((string)$orders) ?></strong>
        <span class="note"><?= e((string)$pending) ?> pending</span></div>
      <div class="card"><span class="mini-title">Members</span><strong class="big"><?= e((string)$members) ?></strong></div>
      <div class="card"><span class="mini-title">Average order</span><strong class="big"><?= e(rm($average)) ?></strong></div>
    </section>

    <div class="grid">
      <section class="card">
        <h2>Sales by plan</h2>
        <?php foreach ($byCategory as $name => $row): ?>
          <div class="bar-row">
            <div class="bar-head"><span><?= e($name) ?></span><span><?= e(rm($row['revenue'])) ?> &middot; <?= e((string)$row['units']) ?> sold</span></div>
            <div class="track"><div class="fill" style="width: <?= pct($row['revenue'], $maxCategory) ?>%"></div></div>
          </div>
        <?php endforeach; ?>
      </section>

      <section class="card">
        <h2>Sales, last 6 months</h2>
        <div class="columns" role="img" aria-label="Monthly sales chart">
          <?php foreach ($monthly as $ym => $total): ?>
            <div class="col">
              <span class="col-val"><?= $total > 0 ? e(number_format($total, 0)) : '' ?></span>
              <div class="col-bar" style="height: <?= $total > 0 ? max(3, pct($total, $maxMonth)) : 0 ?>%" title="<?= e(rm($total)) ?>"></div>
              <span class="col-label"><?= e(date('M', strtotime($ym . '-01'))) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="card">
        <h2>Top products</h2>
        <?php if (!$topProducts): ?>
          <p class="empty">No paid orders yet.</p>
        <?php else: foreach ($topProducts as $i => $p): ?>
          <div class="bar-row">
            <div class="bar-head"><span><?= e((string)($i + 1)) ?>. <?= e($p['name']) ?></span><span><?= e(rm($p['revenue'])) ?> &middot; <?= e((string)$p['units']) ?> sold</span></div>
            <div class="track"><div class="fill alt" style="width: <?= pct($p['revenue'], $maxTop) ?>%"></div></div>
          </div>
        <?php endforeach; endif; ?>
      </section>

      <section class="card">
        <h2>Payment methods</h2>
        <?php if (!$methods): ?>
          <p class="empty">No paid orders yet.</p>
        <?php else: foreach ($methods as $m): ?>
          <div class="bar-row">
            <div class="bar-head"><span><?= e($m['payment_method']) ?></span><span><?= e((string)$m['n']) ?> <?= (int)$m['n'] === 1 ? 'order' : 'orders' ?></span></div>
            <div class="track"><div class="fill alt" style="width: <?= pct($m['n'], $maxMethod) ?>%"></div></div>
          </div>
        <?php endforeach; endif; ?>
      </section>
    </div>

    <section class="card">
      <h2>Recent orders</h2>
      <?php if (!$recent): ?>
        <p class="empty">No orders yet. They will appear here after members check out.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Order</th><th>Member</th><th>Date</th><th>Payment</th><th>Status</th><th class="num">Total</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
              <tr>
                <td>#<?= e((string)$o['order_id']) ?></td>
                <td><?= e($o['full_name']) ?></td>
                <td><?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
                <td><?= e($o['payment_method']) ?></td>
                <td><span class="pill <?= e(strtolower($o['payment_status'])) ?>"><?= e($o['payment_status']) ?></span></td>
                <td class="num"><?= e(rm($o['total_amount'])) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container">&copy; 2026 MindSync prototype, TMF3973 group G05.</div>
  </footer>
</body>
</html>
