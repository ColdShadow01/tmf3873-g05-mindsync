<?php
require_once __DIR__ . '/../config/auth_guard.php';

// POST + CSRF so a random link/image cannot log users out
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? null)) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    $_SESSION['flash_ok'] = 'You have been logged out.';
}
header('Location: login.php');
exit;
