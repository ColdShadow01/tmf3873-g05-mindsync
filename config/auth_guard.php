<?php
date_default_timezone_set('Asia/Kuala_Lumpur');

// Start secure session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'
    ]);
    session_start();
}

// 1. XSS Protection: Always wrap user-generated output with e($var)
function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// 2. RBAC: Require login (redirects Public User to login/register)
function require_login(string $redirect = '../auth/login.php'): void {
    if (empty($_SESSION['user_id'])) {
        header("Location: $redirect");
        exit;
    }
}

// 3. RBAC: Require specific role ('member' or 'admin')
function require_role(string $role, string $redirect = '../auth/login.php'): void {
    require_login($redirect);
    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        die('Access Denied: You do not have permission to view this page.');
    }
}

// 4. CSRF Token Helpers (use in all POST forms)
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return !empty($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// 5. Rubric Password Validation (6-8 chars, 1 uppercase, 1 number, 1 special char, no spaces)
function validate_rubric_password(string $password): bool {
    return (bool) preg_match('/^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])[^\s]{6,8}$/', $password);
}

// 6. Directory Traversal & File Inclusion Protection (allowlist-based)
function safe_filename(string $filename): string {
    return basename(str_replace(['..', '/', '\\'], '', $filename));
}