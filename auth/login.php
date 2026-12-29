<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth_guard.php';
require_once __DIR__ . '/_layout.php';

function redirect_by_role(string $role): void {
    if ($role === 'admin') {
        header('Location: ../admin/index.php');
        exit;
    }
    if (($_SESSION['after_login'] ?? '') === 'checkout') {
        unset($_SESSION['after_login']);
        header('Location: ../checkout/index.php');
        exit;
    }
    header('Location: ../member/dashboard.php');
    exit;
}

if (!empty($_SESSION['user_id'])) {
    redirect_by_role($_SESSION['role'] ?? 'member');
}

const MAX_ATTEMPTS = 5;
const LOCK_SECONDS = 300;

$errors = [];
$email  = '';
$flash  = $_SESSION['flash_ok'] ?? null;
unset($_SESSION['flash_ok']);

$locked_until = (int)($_SESSION['login_locked_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($locked_until > time()) {
        $errors[] = 'Too many failed attempts. Please try again in ' . ceil(($locked_until - time()) / 60) . ' minute(s).';
    } elseif (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid session token. Please refresh the page and try again.';
    } else {
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, role, account_status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // password_verify against a dummy hash when user is missing keeps timing similar
        $hash = $user['password_hash'] ?? '$2y$10$zm02/yz.ar3ItOmp1aVD3e4LlDvKs9aFC0u0mYHqj1Xm0sWTC8DGq';
        if ($user && password_verify($password, $hash)) {
            if (($user['account_status'] ?? 'Active') !== 'Active') {
                $errors[] = 'This account has been deleted.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
                $_SESSION['user_id']   = (int)$user['user_id'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                redirect_by_role($user['role']);
            }
        } else {
            $_SESSION['login_attempts'] = (int)($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= MAX_ATTEMPTS) {
                $_SESSION['login_locked_until'] = time() + LOCK_SECONDS;
                $_SESSION['login_attempts'] = 0;
                $errors[] = 'Too many failed attempts. Login is locked for 5 minutes.';
            } else {
                // Generic message: never reveal whether the email exists
                $errors[] = 'Incorrect email or password.';
            }
        }
    }
}

auth_header('Log in');
?>
<div role="note" aria-label="Academic prototype notice" style="margin: 0 0 16px; padding: 10px 12px; border-radius: 8px; border: 1px solid rgba(217, 119, 6, 0.45); border-left: 4px solid #d97706; background: rgba(245, 158, 11, 0.12); color: inherit; font-size: 0.85rem; line-height: 1.45;">
    <strong>MindSync Academic Demo</strong> &mdash; Universiti Malaysia Sarawak (UNIMAS), TMF3973 Web Application Development. This is a student coursework prototype; please do not reuse real banking or primary account passwords.
</div>

<?php if ($flash): ?><div class="alert ok"><?= e($flash) ?></div><?php endif; ?>
<?php foreach ($errors as $err): ?>
    <div class="alert error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" action="login.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <label for="email">Email</label>
    <input id="email" type="email" name="email" maxlength="120" required value="<?= e($email) ?>">

    <label for="password">Password</label>
    <div class="pw-wrap">
        <input id="password" type="password" name="password" required>
        <button type="button" class="pw-toggle" data-target="password" aria-label="Toggle password visibility" aria-pressed="false">Show</button>
    </div>

    <button type="submit">Log in</button>
</form>
<p class="links">New to MindSync? <a href="register.php">Create an account</a></p>
<?php auth_footer();