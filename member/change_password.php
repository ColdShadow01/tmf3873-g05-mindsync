<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_role('member');
require_once __DIR__ . '/_layout.php';

$errors = [];
$ok = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh the page and try again.';
    }
    $current = (string)($_POST['current_password'] ?? '');
    $new     = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($current, $hash)) {
            $errors[] = 'Current password is incorrect.';
        }
        if (!validate_rubric_password($new)) {
            $errors[] = 'New password must be 6-8 characters with at least 1 uppercase letter, 1 number, 1 special character and no spaces.';
        }
        if ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        }
        if (!$errors && $new === $current) {
            $errors[] = 'New password must be different from the current password.';
        }
    }

    if (!$errors) {
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
        $upd->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        session_regenerate_id(true);
        $ok = true;
    }
}

member_header('Change Password', 'password');
?>
<?php if ($ok): ?><div class="alert ok">Password changed successfully.</div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

<div class="card">
    <form method="post" action="change_password.php" autocomplete="off" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="current_password">Current password</label>
        <input id="current_password" type="password" name="current_password" required>

        <label for="new_password">New password</label>
        <input id="new_password" type="password" name="new_password" maxlength="8" required>
        <div class="hint">6-8 chars, 1 uppercase, 1 number, 1 special character, no spaces.</div>

        <label for="confirm_password">Confirm new password</label>
        <input id="confirm_password" type="password" name="confirm_password" maxlength="8" required>

        <button type="submit" class="primary">Update password</button>
    </form>
</div>
<?php member_footer();
