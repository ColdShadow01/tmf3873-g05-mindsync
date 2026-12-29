<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/_layout.php';

// Already logged in? Send them to the right place.
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . (($_SESSION['role'] ?? '') === 'admin' ? '../admin/index.php' : '../member/dashboard.php'));
    exit;
}

$allowed_levels = ['Form 4', 'Form 5', 'Parent', 'Coordinator'];
$errors = [];
$old = ['full_name' => '', 'email' => '', 'form_level' => 'Form 5', 'phone_no' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh the page and try again.';
    }

    $old['full_name']  = trim((string)($_POST['full_name'] ?? ''));
    $old['email']      = strtolower(trim((string)($_POST['email'] ?? '')));
    $old['form_level'] = (string)($_POST['form_level'] ?? '');
    $old['phone_no']   = trim((string)($_POST['phone_no'] ?? ''));
    $password          = (string)($_POST['password'] ?? '');
    $confirm           = (string)($_POST['confirm_password'] ?? '');

    if ($old['full_name'] === '' || mb_strlen($old['full_name']) > 100) {
        $errors[] = 'Full name is required (max 100 characters).';
    } elseif (!preg_match('/^[A-Za-z\s]+$/', $old['full_name'])) {
        $errors[] = 'Full name must contain alphabet letters and spaces only.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 120) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!in_array($old['form_level'], $allowed_levels, true)) {
        $errors[] = 'Please choose a valid level.';
    }
    if ($old['phone_no'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $old['phone_no'])) {
        $errors[] = 'Phone number may only contain digits, +, - and spaces (7-20 characters).';
    }
    if (!validate_rubric_password($password)) {
        $errors[] = 'Password must be 6-8 characters with at least 1 uppercase letter, 1 number, 1 special character and no spaces.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$old['email']]);
        if ($stmt->fetchColumn()) {
            $errors[] = 'That email is already registered. Please log in instead.';
        }
    }

    if (!$errors) {
        $ins = $pdo->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, form_level, phone_no)
             VALUES (?, ?, ?, \'member\', ?, ?)'
        );
        $ins->execute([
            $old['full_name'],
            $old['email'],
            password_hash($password, PASSWORD_DEFAULT),
            $old['form_level'],
            $old['phone_no'] !== '' ? $old['phone_no'] : null,
        ]);
        $_SESSION['flash_ok'] = 'Registration successful! Please log in.';
        header('Location: login.php');
        exit;
    }
}

auth_header('Create your account');
?>
<div role="note" aria-label="Academic prototype notice" style="margin: 0 0 16px; padding: 10px 12px; border-radius: 8px; border: 1px solid rgba(217, 119, 6, 0.45); border-left: 4px solid #d97706; background: rgba(245, 158, 11, 0.12); color: inherit; font-size: 0.85rem; line-height: 1.45;">
    <strong>MindSync Academic Demo</strong> &mdash; Universiti Malaysia Sarawak (UNIMAS), TMF3973 Web Application Development. This is a student coursework prototype; please do not reuse real banking or primary account passwords.
</div>

<?php foreach ($errors as $err): ?>
    <div class="alert error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" action="register.php" autocomplete="off" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <label for="full_name">Full name</label>
    <input id="full_name" name="full_name" maxlength="100" required value="<?= e($old['full_name']) ?>">

    <label for="email">Email</label>
    <input id="email" type="email" name="email" maxlength="120" required value="<?= e($old['email']) ?>">

    <label for="form_level">I am a</label>
    <select id="form_level" name="form_level">
        <?php foreach ($allowed_levels as $lvl): ?>
            <option value="<?= e($lvl) ?>" <?= $old['form_level'] === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="phone_no">Phone (optional)</label>
    <input id="phone_no" name="phone_no" maxlength="20" value="<?= e($old['phone_no']) ?>">

    <label for="password">Password</label>
    <div class="pw-wrap">
        <input id="password" type="password" name="password" maxlength="8" required>
        <button type="button" class="pw-toggle" data-target="password" aria-label="Toggle password visibility" aria-pressed="false">Show</button>
    </div>
    <div class="hint">6-8 chars, 1 uppercase, 1 number, 1 special character, no spaces.</div>

    <label for="confirm_password">Confirm password</label>
    <div class="pw-wrap">
        <input id="confirm_password" type="password" name="confirm_password" maxlength="8" required>
        <button type="button" class="pw-toggle" data-target="confirm_password" aria-label="Toggle confirm password visibility" aria-pressed="false">Show</button>
    </div>
    <button type="submit">Register</button>
</form>
<p class="links">Already have an account? <a href="login.php">Log in</a></p>
<?php auth_footer();