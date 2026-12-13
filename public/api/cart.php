<?php
/*
  api/cart.php: the guest cart.
  the cart is saved in $_SESSION['cart'] as  [pack id => quantity],
  so after the guest registers/logs in, the same cart is still there for checkout.

  GET  -> returns the cart
  POST -> json body { action: "add" | "set" | "remove" | "clear", id, qty }
          must send the csrf token in the X-CSRF-Token header

  prices ALWAYS come from our own pack list, never from the browser,
  otherwise someone could edit the price in devtools and pay RM0.01 lol
*/

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/packs_data.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

const MAX_QTY_PER_PACK = 10;

// send a json reply and stop
function reply($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

// turn the session cart into something the page can show (names, prices, totals)
function cart_summary()
{
    $items = [];
    $count = 0;
    $packCount = 0;
    $subtotal = 0.0;

    foreach ($_SESSION['cart'] as $id => $qty) {
        $pack = find_pack($id);
        if ($pack === null) {
            unset($_SESSION['cart'][$id]); // pack was removed from the shop, drop it
            continue;
        }
        $line = $pack['price'] * $qty;
        $items[] = [
            'id'        => $pack['id'],
            'title'     => pack_text($pack, 'title'),
            'code'      => $pack['code'],
            'category'  => $pack['category'],
            'type'      => $pack['type'],
            'price'     => $pack['price'],
            'qty'       => $qty,
            'lineTotal' => round($line, 2),
        ];
        $count += $qty;
        $subtotal += $line;
        if ($pack['type'] === 'single') {
            $packCount += $qty;
        }
    }

    return [
        'items'        => $items,
        'count'        => $count,
        'subtotal'     => round($subtotal, 2),
        // business plan: shipping is free for 2 or more single packs (the plan already includes delivery)
        'packCount'    => $packCount,
        'freeShipping' => $packCount >= 2,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    reply(cart_summary());
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(['error' => 'Method not allowed'], 405);
}

// csrf check, hash_equals compares safely
// verify_csrf() is from wan's config/auth_guard.php
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf($token)) {
    reply(['error' => t('err_session')], 403);
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    reply(['error' => t('err_bad_request')], 400);
}

$action = $body['action'] ?? '';
$id     = isset($body['id']) ? (int) $body['id'] : 0;
$qty    = isset($body['qty']) ? (int) $body['qty'] : 1;

if ($action === 'clear') {
    $_SESSION['cart'] = [];
    reply(cart_summary());
}

$pack = find_pack($id);
if ($pack === null) {
    reply(['error' => t('err_no_pack')], 404);
}

// the monthly plan only makes sense once per cart
$maxQty = $pack['type'] === 'subscription' ? 1 : MAX_QTY_PER_PACK;

if ($action === 'add') {
    $current = $_SESSION['cart'][$id] ?? 0;
    $_SESSION['cart'][$id] = min($current + max(1, $qty), $maxQty);
} elseif ($action === 'set') {
    if ($qty <= 0) {
        unset($_SESSION['cart'][$id]);
    } else {
        $_SESSION['cart'][$id] = min($qty, $maxQty);
    }
} elseif ($action === 'remove') {
    unset($_SESSION['cart'][$id]);
} else {
    reply(['error' => t('err_bad_request')], 400);
}

$summary = cart_summary();
$summary['added'] = pack_text($pack, 'title'); // so the page can say "Added Physics Form 4"
reply($summary);
