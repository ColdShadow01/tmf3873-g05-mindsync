<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_role('member');
require_once __DIR__ . '/_layout.php';

$allowed_levels = ['Form 4', 'Form 5', 'Parent', 'Coordinator'];
$user   = load_member($pdo);
$errors = [];
$ok     = $_SESSION['flash_ok'] ?? null;
unset($_SESSION['flash_ok']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'delete_account') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh and try again.';
    } else {
        $confirmPass = (string)($_POST['delete_password'] ?? '');
        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $pwStmt->execute([$user['user_id']]);
        $hash = $pwStmt->fetchColumn();

        if (!$hash || !password_verify($confirmPass, $hash)) {
            $errors[] = 'Incorrect password. Account was not deleted.';
        } else {
            $del = $pdo->prepare(
                "UPDATE users
                    SET account_status = 'Deleted', subscription_status = 'Cancelled'
                  WHERE user_id = ?"
            );
            $del->execute([$user['user_id']]);

            $_SESSION = [];
            session_destroy();
            session_start();
            $_SESSION['flash_ok'] = 'Your account has been deleted.';
            header('Location: ../auth/login.php');
            exit;
        }
    }
} else {
    // keep your existing profile update code inside this else block
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh the page and try again.';
    }
    $name    = trim((string)($_POST['full_name'] ?? ''));
    $level   = (string)($_POST['form_level'] ?? '');
    $phone   = trim((string)($_POST['phone_no'] ?? ''));
    $address = trim((string)($_POST['shipping_address'] ?? ''));

    if ($name === '' || mb_strlen($name) > 100) {
    $errors[] = 'Full name is required (max 100 characters).';
    } elseif (!preg_match('/^[A-Za-z\s]+$/', $name)) {
    $errors[] = 'Full name must contain alphabet letters and spaces only.';
    }
    if (!in_array($level, $allowed_levels, true)) $errors[] = 'Please choose a valid level.';
    if ($phone !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Phone number format is invalid.';
    if (mb_strlen($address) > 500)               $errors[] = 'Address is too long (max 500 characters).';

    if (!$errors) {
        $upd = $pdo->prepare('UPDATE users SET full_name = ?, form_level = ?, phone_no = ?, shipping_address = ? WHERE user_id = ?');
        $upd->execute([$name, $level, $phone !== '' ? $phone : null, $address !== '' ? $address : null, $user['user_id']]);
        $_SESSION['full_name'] = $name;
        $_SESSION['flash_ok']  = 'Profile updated successfully.';
        header('Location: profile.php'); // PRG pattern
        exit;
    }
    // keep what the user typed
    $user['full_name'] = $name; $user['form_level'] = $level;
    $user['phone_no'] = $phone; $user['shipping_address'] = $address;
    }
}

member_header('My Profile', 'profile');
?>
<?php if ($ok): ?><div class="alert ok"><?= e($ok) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?><div class="alert error"><?= e($err) ?></div><?php endforeach; ?>

<div class="card">
    <form method="post" action="profile.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label>Email</label>
        <input value="<?= e($user['email']) ?>" readonly>
        <div class="hint">Email cannot be changed.</div>

        <label for="full_name">Full name</label>
        <input id="full_name" name="full_name" maxlength="100" required value="<?= e($user['full_name']) ?>">

        <label for="form_level">Level</label>
        <select id="form_level" name="form_level">
            <?php foreach ($allowed_levels as $lvl): ?>
                <option value="<?= e($lvl) ?>" <?= $user['form_level'] === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="phone_no">Phone</label>
        <input id="phone_no" name="phone_no" maxlength="20" value="<?= e($user['phone_no']) ?>">

        <label for="shipping_address">Shipping address (used at checkout)</label>
        <textarea id="shipping_address" name="shipping_address" rows="3" maxlength="500"><?= e($user['shipping_address']) ?></textarea>

        <button type="submit" class="primary">Save changes</button>
    </form>
</div>
<div class="card danger-zone">
    <h2>Delete Account</h2>
    <p class="muted">Deleting your account will cancel any active subscription and disable login permanently.</p>
    <form method="post" action="profile.php" onsubmit="return confirm('Are you sure you want to permanently delete your account?');">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete_account">
        <label for="delete_password">Confirm your password to delete</label>
        <input id="delete_password" type="password" name="delete_password" required>
        <button type="submit" class="btn-danger">Delete My Account</button>
    </form>
</div>
<?php member_footer();
