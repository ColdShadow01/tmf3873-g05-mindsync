<?php
/*
  MindSync - public storefront
  bootstrap.php: the small "setup" file every public page and api includes first.

  it does 4 things:
    1. loads wan's config/auth_guard.php, which starts the secure session and gives us
       e() (XSS escape), csrf_token() / verify_csrf() and require_role()
       (the guest cart lives in $_SESSION so it survives into register/checkout)
    2. loads the english / bahasa melayu text (lang.php)
    3. makes sure a csrf token exists so other websites cant secretly post to our cart api
    4. adds two small helpers of our own: rm() for ringgit and is_logged_in()

  why we use auth_guard.php instead of our own e():
    bryan's and amreen's pages also include auth_guard.php. if both files declared e(),
    php would crash with "Cannot redeclare e()". so there is only ONE e(), wan's one.
*/

require_once __DIR__ . '/../../config/auth_guard.php';

// english / bahasa melayu text, gives us t('key')
require_once __DIR__ . '/lang.php';

// one token per session, made only the first time (same key auth_guard uses)
csrf_token();

// format a number as ringgit, eg 14.9 -> "RM14.90"
if (!function_exists('rm')) {
    function rm($amount)
    {
        return 'RM' . number_format((float) $amount, 2);
    }
}

// is someone logged in? (bryan's login sets $_SESSION['user_id'] and $_SESSION['role'])
if (!function_exists('is_logged_in')) {
    function is_logged_in()
    {
        return !empty($_SESSION['user_id']);
    }
}

// where "My account" should go: admins to farid's dashboard, members to bryan's
if (!function_exists('account_url')) {
    function account_url($base = '')
    {
        return $base . ((($_SESSION['role'] ?? '') === 'admin') ? 'admin/index.php' : 'member/dashboard.php');
    }
}
