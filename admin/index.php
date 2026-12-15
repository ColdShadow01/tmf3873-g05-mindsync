<?php
// Admin Dashboard: Analytics (Chart.js), Transaction Filters & PDF Report, Product CRUD, Members & Statuses
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/../config/db.php';

require_role('admin');

// ---------- helpers ----------
function run(PDO $pdo, string $sql, array $params = []): array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
function one(PDO $pdo, string $sql, array $params = []) {
    $row = run($pdo, $sql, $params)[0] ?? [];
    return $row ? array_values($row)[0] : 0;
}
function rm($amount): string { return 'RM ' . number_format((float)$amount, 2); }

$allowedCategories = ['Monthly Plan', 'Single Pack', 'Bulk Plan'];
$allowedForms      = ['Form 4', 'Form 5', 'Form 4 & 5'];
$allowedPeriods    = ['daily', 'weekly', 'monthly'];

$period = $_GET['period'] ?? 'monthly';
if (!in_array($period, $allowedPeriods, true)) {
    $period = 'monthly';
}

// ---------- handle Product CRUD (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $_SESSION['admin_flash'] = ['type' => 'error', 'msg' => 'Invalid session token. Please refresh and try again.'];
        header('Location: index.php?period=' . urlencode($period) . '#products');
        exit;
    }

    try {
        if ($action === 'create_product' || $action === 'update_product') {
            $name        = trim((string)($_POST['name'] ?? ''));
            $category    = (string)($_POST['category'] ?? '');
            $formLevel   = (string)($_POST['form_level'] ?? '');
            $description = trim((string)($_POST['description'] ?? ''));
            $price       = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
            $isActive    = isset($_POST['is_active']) ? 1 : 0;

            if ($name === '' || mb_strlen($name) > 120) {
                throw new InvalidArgumentException('Product name is required (max 120 characters).');
            }
            if (!in_array($category, $allowedCategories, true)) {
                throw new InvalidArgumentException('Invalid product category.');
            }
            if (!in_array($formLevel, $allowedForms, true)) {
                throw new InvalidArgumentException('Invalid form level.');
            }
            if ($price === false || $price <= 0) {
                throw new InvalidArgumentException('Price must be a valid amount greater than 0.');
            }

            if ($action === 'create_product') {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (name, category, form_level, description, price, is_active)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $category, $formLevel, $description, $price, $isActive]);
                $_SESSION['admin_flash'] = ['type' => 'ok', 'msg' => 'Product added successfully.'];
            } else {
                $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
                if (!$productId || $productId <= 0) {
                    throw new InvalidArgumentException('Invalid product ID.');
                }
                $stmt = $pdo->prepare(
                    'UPDATE products
                        SET name = ?, category = ?, form_level = ?, description = ?, price = ?, is_active = ?
                      WHERE product_id = ?'
                );
                $stmt->execute([$name, $category, $formLevel, $description, $price, $isActive, $productId]);
                $_SESSION['admin_flash'] = ['type' => 'ok', 'msg' => 'Product #' . $productId . ' updated successfully.'];
            }
        } elseif ($action === 'delete_product') {
            $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
            if (!$productId || $productId <= 0) {
                throw new InvalidArgumentException('Invalid product ID.');
            }
            $stmt = $pdo->prepare('DELETE FROM products WHERE product_id = ?');
            $stmt->execute([$productId]);
            $_SESSION['admin_flash'] = ['type' => 'ok', 'msg' => 'Product #' . $productId . ' deleted.'];
        }
    } catch (InvalidArgumentException $e) {
        $_SESSION['admin_flash'] = ['type' => 'error', 'msg' => $e->getMessage()];
    } catch (PDOException $e) {
        error_log('Admin CRUD error: ' . $e->getMessage());
        $_SESSION['admin_flash'] = ['type' => 'error', 'msg' => 'Database error while saving changes.'];
    }

    header('Location: index.php?period=' . urlencode($period) . '#products');
    exit;
}

$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

// Optional edit target (?edit=ID)
$editProduct = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

// ---------- period filter window ----------
if ($period === 'daily') {
    $periodLabel = 'Daily (Last 14 Days)';
    $sinceDate   = date('Y-m-d 00:00:00', strtotime('-13 days'));
    $groupSql    = "DATE_FORMAT(created_at, '%Y-%m-%d')";
} elseif ($period === 'weekly') {
    $periodLabel = 'Weekly (Last 8 Weeks)';
    $sinceDate   = date('Y-m-d 00:00:00', strtotime('-7 weeks monday this week'));
    $groupSql    = "DATE_FORMAT(created_at, '%x-W%v')";
} else {
    $periodLabel = 'Monthly (Last 6 Months)';
    $sinceDate   = date('Y-m-01 00:00:00', strtotime('first day of -5 month'));
    $groupSql    = "DATE_FORMAT(created_at, '%Y-%m')";
}

// ---------- queries ----------
try {
    // Filtered KPIs for the selected period
    $sales     = (float) one($pdo, "SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status = ? AND created_at >= ?", ['Paid', $sinceDate]);
    $orders    = (int)   one($pdo, "SELECT COUNT(*) FROM orders WHERE payment_status = ? AND created_at >= ?", ['Paid', $sinceDate]);
    $pending   = (int)   one($pdo, "SELECT COUNT(*) FROM orders WHERE payment_status = ? AND created_at >= ?", ['Pending', $sinceDate]);
    $cancelled = (int)   one($pdo, "SELECT COUNT(*) FROM orders WHERE payment_status = ? AND created_at >= ?", ['Cancelled', $sinceDate]);
    $average   = $orders > 0 ? $sales / $orders : 0;

    // Registered members (Read — includes subscription & account status)
    $membersList = run($pdo,
        "SELECT user_id, full_name, email, form_level, phone_no,
                subscription_status, account_status, created_at
           FROM users
          WHERE role = ?
          ORDER BY created_at DESC", ['member']);
    $memberCount = count($membersList);

    $activeMemberCount  = 0;
    $deletedMemberCount = 0;
    foreach ($membersList as $m) {
        if (($m['account_status'] ?? 'Active') === 'Active') {
            $activeMemberCount++;
        } else {
            $deletedMemberCount++;
        }
    }

    // Products list (Read for CRUD)
    $productsList = run($pdo,
        "SELECT product_id, name, category, form_level, description, price, is_active
           FROM products
          ORDER BY product_id ASC");

    if ($editId) {
        foreach ($productsList as $p) {
            if ((int)$p['product_id'] === $editId) {
                $editProduct = $p;
                break;
            }
        }
    }

    // Chart 1: Revenue trend grouped by selected period
    $trendBuckets = [];
    if ($period === 'daily') {
        for ($i = 13; $i >= 0; $i--) {
            $k = date('Y-m-d', strtotime("-$i days"));
            $trendBuckets[$k] = ['label' => date('d M', strtotime($k)), 'total' => 0.0];
        }
    } elseif ($period === 'weekly') {
        for ($i = 7; $i >= 0; $i--) {
            $ts = strtotime("-$i weeks monday this week");
            $k  = date('o-\WW', $ts);
            $trendBuckets[$k] = ['label' => 'Wk ' . date('d M', $ts), 'total' => 0.0];
        }
    } else {
        for ($i = 5; $i >= 0; $i--) {
            $k = date('Y-m', strtotime("first day of -$i month"));
            $trendBuckets[$k] = ['label' => date('M Y', strtotime($k . '-01')), 'total' => 0.0];
        }
    }

    $trendRows = run($pdo,
        "SELECT $groupSql AS bucket, SUM(total_amount) AS total
           FROM orders
          WHERE payment_status = ? AND created_at >= ?
          GROUP BY bucket", ['Paid', $sinceDate]);
    foreach ($trendRows as $r) {
        if (isset($trendBuckets[$r['bucket']])) {
            $trendBuckets[$r['bucket']]['total'] = round((float)$r['total'], 2);
        }
    }

    // Chart 2: Revenue by plan category for the selected period
    $byCategory = ['Monthly Plan' => 0.0, 'Single Pack' => 0.0, 'Bulk Plan' => 0.0];
    foreach (run($pdo,
        "SELECT p.category, SUM(oi.subtotal) AS revenue
           FROM order_items oi
           JOIN orders o   ON o.order_id = oi.order_id
           JOIN products p ON p.product_id = oi.product_id
          WHERE o.payment_status = ? AND o.created_at >= ?
          GROUP BY p.category", ['Paid', $sinceDate]) as $r) {
        $byCategory[$r['category']] = round((float)$r['revenue'], 2);
    }

    // Filtered transaction records (used for both on-screen table and PDF report)
    $transactions = run($pdo,
        "SELECT o.order_id, u.full_name, u.email, o.total_amount, o.shipping_fee,
                o.payment_method, o.payment_status, o.created_at
           FROM orders o
           JOIN users u ON u.user_id = o.user_id
          WHERE o.created_at >= ?
          ORDER BY o.created_at DESC, o.order_id DESC", [$sinceDate]);

} catch (PDOException $ex) {
    error_log('Admin dashboard error: ' . $ex->getMessage());
    http_response_code(500);
    die('Could not load the admin dashboard. Please try again later.');
}

$chartPayload = [
    'trendLabels' => array_values(array_map(fn($b) => $b['label'], $trendBuckets)),
    'trendData'   => array_values(array_map(fn($b) => $b['total'], $trendBuckets)),
    'catLabels'   => array_keys($byCategory),
    'catData'     => array_values($byCategory),
];
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | MindSync</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Rubik:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="icon" type="image/png" href="img/logo-icon.png">
  <link rel="stylesheet" href="admin.css">
  <script>
    try {
      var saved = localStorage.getItem('mindsync-theme');
      var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-theme', theme);
    } catch (e) {}
  </script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
  <script src="admin.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header no-print">
    <div class="container header-inner">
      <a class="brand" href="../index.php" aria-label="MindSync home">
        <img class="logo-icon" src="img/logo-icon.png" alt="" width="34" height="34">
        <img class="logo-word logo-light" src="img/logo-word-light.png" alt="MindSync" height="26">
        <img class="logo-word logo-dark" src="img/logo-word-dark.png" alt="MindSync" height="26">
        <span class="plan-tag">Admin</span>
      </a>
      <nav class="admin-nav" aria-label="Admin sections">
        <a href="#analytics">Analytics</a>
        <a href="#transactions">Transactions</a>
        <a href="#products">Products</a>
        <a href="#members">Members</a>
      </nav>
      <div class="header-actions">
        <button type="button" class="icon-button theme-toggle" data-theme-toggle aria-label="Switch between light and dark mode">
          <svg class="icon icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
          <svg class="icon icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
        </button>
        <a class="btn btn-secondary btn-sm" href="../index.php">View site</a>
        <form method="post" action="../auth/logout.php" class="inline-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn btn-danger btn-sm">Log out</button>
        </form>
      </div>
    </div>
  </header>

  <main id="main" class="container page">
    <div class="page-head" id="analytics">
      <div>
        <p class="mini-title">MindSync Administration</p>
        <h1>Admin <span class="text-blue">dashboard</span></h1>
        <p class="lead">
          Showing <strong><?= e($periodLabel) ?></strong> &middot; Report generated <?= e(date('d M Y, H:i')) ?>.
        </p>
      </div>
      <div class="toolbar no-print">
        <div class="filter-tabs" role="group" aria-label="Transaction period filter">
          <a class="tab <?= $period === 'daily' ? 'active' : '' ?>" href="?period=daily">Daily</a>
          <a class="tab <?= $period === 'weekly' ? 'active' : '' ?>" href="?period=weekly">Weekly</a>
          <a class="tab <?= $period === 'monthly' ? 'active' : '' ?>" href="?period=monthly">Monthly</a>
        </div>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save PDF Report</button>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert <?= e($flash['type']) ?> no-print"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <section class="kpis" aria-label="Key metrics">
      <div class="card"><span class="mini-title">Paid sales (<?= e($period) ?>)</span><strong class="big"><?= e(rm($sales)) ?></strong></div>
      <div class="card"><span class="mini-title">Paid orders</span><strong class="big"><?= e((string)$orders) ?></strong>
        <span class="note"><?= e((string)$pending) ?> pending &middot; <?= e((string)$cancelled) ?> cancelled</span></div>
      <div class="card"><span class="mini-title">Active members</span><strong class="big"><?= e((string)$activeMemberCount) ?></strong>
        <span class="note"><?= e((string)$deletedMemberCount) ?> deleted</span></div>
      <div class="card"><span class="mini-title">Average order</span><strong class="big"><?= e(rm($average)) ?></strong></div>
    </section>

    <!-- Dynamic Chart.js Graphs -->
    <div class="grid">
      <section class="card">
        <h2>Sales trend &mdash; <?= e($periodLabel) ?></h2>
        <div class="chart-box"><canvas id="salesTrendChart" aria-label="Sales trend chart"></canvas></div>
      </section>

      <section class="card">
        <h2>Revenue by plan category</h2>
        <div class="chart-box"><canvas id="categoryChart" aria-label="Revenue by plan category chart"></canvas></div>
      </section>
    </div>

    <!-- Filtered Transaction Summary & Printable Report -->
    <section class="card section-gap" id="transactions">
      <div class="card-head">
        <h2>Transaction records (<?= e($periodLabel) ?>)</h2>
        <span class="muted"><?= count($transactions) ?> record(s)</span>
      </div>
      <?php if (!$transactions): ?>
        <p class="empty">No transactions found for this period.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Order</th>
                <th>Member</th>
                <th>Date &amp; Time</th>
                <th>Method</th>
                <th>Status</th>
                <th class="num">Shipping</th>
                <th class="num">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($transactions as $o): ?>
                <tr>
                  <td>#<?= (int)$o['order_id'] ?></td>
                  <td><?= e($o['full_name']) ?></td>
                  <td><?= e(date('d M Y, H:i', strtotime($o['created_at']))) ?></td>
                  <td><?= e($o['payment_method']) ?></td>
                  <td><span class="pill <?= e(strtolower($o['payment_status'])) ?>"><?= e($o['payment_status']) ?></span></td>
                  <td class="num"><?= e(rm($o['shipping_fee'])) ?></td>
                  <td class="num"><?= e(rm($o['total_amount'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <!-- Product Management (Create, Read, Update, Delete) -->
    <section class="card section-gap no-print" id="products">
      <div class="card-head">
        <h2>Product &amp; price management (CRUD)</h2>
        <?php if ($editProduct): ?>
          <a class="btn btn-secondary btn-sm" href="index.php?period=<?= e($period) ?>#products">Cancel edit</a>
        <?php endif; ?>
      </div>

      <form method="post" action="index.php?period=<?= e($period) ?>" class="crud-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editProduct ? 'update_product' : 'create_product' ?>">
        <?php if ($editProduct): ?>
          <input type="hidden" name="product_id" value="<?= (int)$editProduct['product_id'] ?>">
        <?php endif; ?>

        <div class="form-grid">
          <div class="field">
            <label for="p_name">Product name</label>
            <input id="p_name" name="name" maxlength="120" required value="<?= e($editProduct['name'] ?? '') ?>" placeholder="e.g. Biology KSSM Pocket Pack">
          </div>
          <div class="field">
            <label for="p_category">Category</label>
            <select id="p_category" name="category" required>
              <?php foreach ($allowedCategories as $cat): ?>
                <option value="<?= e($cat) ?>" <?= ($editProduct['category'] ?? '') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="p_form">Form level</label>
            <select id="p_form" name="form_level" required>
              <?php foreach ($allowedForms as $fl): ?>
                <option value="<?= e($fl) ?>" <?= ($editProduct['form_level'] ?? '') === $fl ? 'selected' : '' ?>><?= e($fl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="p_price">Price (RM)</label>
            <input id="p_price" name="price" type="number" step="0.01" min="0.50" required value="<?= e(isset($editProduct['price']) ? number_format((float)$editProduct['price'], 2, '.', '') : '') ?>" placeholder="14.90">
          </div>
          <div class="field field-wide">
            <label for="p_desc">Description / Topics</label>
            <input id="p_desc" name="description" value="<?= e($editProduct['description'] ?? '') ?>" placeholder="Short summary of KSSM chapters included">
          </div>
          <div class="field field-check">
            <label class="check-label">
              <input type="checkbox" name="is_active" value="1" <?= !isset($editProduct) || (int)$editProduct['is_active'] === 1 ? 'checked' : '' ?>>
              Active on storefront
            </label>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">
          <?= $editProduct ? 'Update product #' . (int)$editProduct['product_id'] : '+ Add new product' ?>
        </button>
      </form>

      <div class="table-wrap" style="margin-top: 20px;">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Name</th>
              <th>Category</th>
              <th>Form</th>
              <th class="num">Price</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($productsList as $p): ?>
              <tr>
                <td>#<?= (int)$p['product_id'] ?></td>
                <td><?= e($p['name']) ?></td>
                <td><?= e($p['category']) ?></td>
                <td><?= e($p['form_level']) ?></td>
                <td class="num"><?= e(rm($p['price'])) ?></td>
                <td><span class="pill <?= (int)$p['is_active'] ? 'paid' : 'failed' ?>"><?= (int)$p['is_active'] ? 'Active' : 'Hidden' ?></span></td>
                <td class="actions-cell">
                  <a class="btn btn-secondary btn-xs" href="index.php?period=<?= e($period) ?>&edit=<?= (int)$p['product_id'] ?>#products">Edit</a>
                  <form method="post" action="index.php?period=<?= e($period) ?>" class="inline-form" onsubmit="return confirm('Delete product #<?= (int)$p['product_id'] ?>?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete_product">
                    <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                    <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Registered Members List (Read) -->
    <section class="card section-gap no-print" id="members">
      <div class="card-head">
        <h2>Registered member accounts</h2>
        <span class="muted"><?= $activeMemberCount ?> active &middot; <?= $deletedMemberCount ?> deleted (<?= $memberCount ?> total)</span>
      </div>
      <?php if (!$membersList): ?>
        <p class="empty">No registered members yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Level</th>
                <th>Phone</th>
                <th>Subscription</th>
                <th>Account</th>
                <th>Joined</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($membersList as $m): ?>
                <?php
                  $subStatus = $m['subscription_status'] ?? 'None';
                  $accStatus = $m['account_status'] ?? 'Active';
                ?>
                <tr>
                  <td>#<?= (int)$m['user_id'] ?></td>
                  <td><?= e($m['full_name']) ?></td>
                  <td><?= e($m['email']) ?></td>
                  <td><?= e($m['form_level']) ?></td>
                  <td><?= e($m['phone_no'] ?: '—') ?></td>
                  <td><span class="pill <?= e(strtolower($subStatus)) ?>"><?= e($subStatus) ?></span></td>
                  <td><span class="pill <?= e(strtolower($accStatus)) ?>"><?= e($accStatus) ?></span></td>
                  <td><?= e(date('d M Y', strtotime($m['created_at']))) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container">&copy; <?= date('Y') ?> MindSync prototype, TMF3973 group G05.</div>
  </footer>

  <script>
    window.addEventListener('DOMContentLoaded', function () {
      if (typeof Chart === 'undefined') return;
      var data = <?= json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

      var trendCtx = document.getElementById('salesTrendChart');
      if (trendCtx) {
        new Chart(trendCtx, {
          type: 'bar',
          data: {
            labels: data.trendLabels,
            datasets: [{
              label: 'Paid Sales (RM)',
              data: data.trendData,
              backgroundColor: '#2D6FE3',
              borderRadius: 6
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
          }
        });
      }

      var catCtx = document.getElementById('categoryChart');
      if (catCtx) {
        new Chart(catCtx, {
          type: 'doughnut',
          data: {
            labels: data.catLabels,
            datasets: [{
              data: data.catData,
              backgroundColor: ['#2D6FE3', '#0F7383', '#C77700']
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
          }
        });
      }
    });
  </script>
</body>
</html>