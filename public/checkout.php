<?php
/*
  checkout.php: the "Checkout" button in the cart comes here first.
  this page doesnt show anything, it just decides where to send you:

    - empty cart          -> back to the shop
    - not logged in       -> auth/register.php (bryan's page), as the task says
    - already logged in   -> checkout/ (amreen's page)

  the cart stays in the session, so nothing is lost when you go register.
*/

require_once __DIR__ . '/includes/bootstrap.php';

if (empty($_SESSION['cart'])) {
    header('Location: ../index.php#packs');
    exit;
}

if (!is_logged_in()) {
    // remember that they were trying to check out, so register/login can send them back
    $_SESSION['after_login'] = 'checkout';
    header('Location: ../auth/register.php?next=checkout');
    exit;
}

header('Location: ../checkout/index.php');
exit;
