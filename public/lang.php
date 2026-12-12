<?php
/*
  lang.php (the page, not the include): the BM / EN button links here.
  example: public/lang.php?to=ms&back=/mindsync/index.php

  it saves the language in the session and sends you back to the page you were on.
  "back" must start with / and not // so nobody can use this link to bounce people
  to some other website (open redirect).
*/

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/lang.php';

$to = $_GET['to'] ?? 'en';
if (in_array($to, SUPPORTED_LANGS, true)) {
    $_SESSION['lang'] = $to;
}

$back = $_GET['back'] ?? '';
$isLocalPath = is_string($back) && preg_match('#^/(?!/)#', $back) === 1 && strpos($back, '\\') === false;

header('Location: ' . ($isLocalPath ? $back : '../index.php'));
exit;
