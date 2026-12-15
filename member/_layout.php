<?php
// Shared layout for member pages. Call require_role('member') BEFORE member_header().
function member_header(string $title, string $active = ''): void {
    $nav = [
        'dashboard' => ['dashboard.php', 'Dashboard'],
        'orders'    => ['orders.php', 'My Orders'],
        'profile'   => ['profile.php', 'My Profile'],
        'password'  => ['change_password.php', 'Change Password'],
    ]; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — MindSync</title>
    <link rel="stylesheet" href="member.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="../index.php">MindSync</a>
    <nav>
        <?php foreach ($nav as $key => [$href, $label]): ?>
            <a href="<?= e($href) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <form method="post" action="../auth/logout.php" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="linklike">Log out</button>
        </form>
    </nav>
</header>
<main class="container">
    <h1><?= e($title) ?></h1>
<?php }

function member_footer(): void { ?>
</main>
</body>
</html>
<?php }

function load_member(PDO $pdo): array {
    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, email, role, subscription_status, account_status,
                form_level, phone_no, shipping_address, created_at
           FROM users
          WHERE user_id = ?'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();
    if (!$u || ($u['account_status'] ?? 'Active') !== 'Active') {
        session_destroy();
        header('Location: ../auth/login.php');
        exit;
    }
    return $u;
}
