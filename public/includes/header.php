<?php
/*
  header.php: top of every public page (head tags, top bar, nav).

  before including this, a page can set:
    $base      = path back to the project root, eg '' for index.php, '../' for a page inside a folder
    $pageTitle = text for the browser tab (default comes from lang.php)
*/

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/packs_data.php'; // for monthly_plan_id() on the Subscribe button

$base = $base ?? '';
$pageTitle = $pageTitle ?? t('page_title');

// the language button sends you to the other language, then back to this same page
$otherLang = current_lang() === 'en' ? 'ms' : 'en';
$langUrl = $base . 'public/lang.php?to=' . $otherLang . '&back=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/');
?>
<!DOCTYPE html>
<html lang="<?= current_lang() === 'ms' ? 'ms' : 'en' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e(t('meta_description')) ?>">
  <!-- the cart api checks this token on every add/remove -->
  <meta name="csrf-token" content="<?= e($_SESSION['csrf_token']) ?>">
  <meta name="theme-color" content="#2D6FE3">
  <title><?= e($pageTitle) ?></title>

  <!--
    dark mode: this tiny script runs BEFORE the css loads, so the page doesnt flash white first.
    it uses the choice saved last time, or the phone/pc setting if theres no saved choice.
  -->
  <script>
    (function () {
      var theme = null;
      try { theme = localStorage.getItem('mindsync-theme'); } catch (err) {}
      if (theme !== 'dark' && theme !== 'light') {
        theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      }
      document.documentElement.setAttribute('data-theme', theme);
    })();
  </script>

  <!-- fonts: Rubik for headings (a bit rounder and friendlier), Inter for reading -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Rubik:wght@500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="<?= e($base) ?>assets/css/style.css">
  <link rel="icon" href="<?= e($base) ?>assets/img/favicon.png" type="image/png">
</head>
<body>
  <!-- keyboard users can jump straight past the menu -->
  <a class="skip-link" href="#main"><?= e(t('skip')) ?></a>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="<?= e($base) ?>index.php" aria-label="<?= e(t('home_aria')) ?>">
        <?= brand_logo($base) ?>
      </a>

      <!-- same links as UI-01 in our SRS. on phones this turns into the dropdown from the menu button -->
      <nav class="main-nav" id="main-nav" aria-label="<?= e(t('nav_main')) ?>" data-menu>
        <a href="<?= e($base) ?>index.php#plans"><?= e(t('nav_plans')) ?></a>
        <a href="<?= e($base) ?>index.php#how"><?= e(t('nav_how')) ?></a>
        <a href="<?= e($base) ?>index.php#packs"><?= e(t('nav_packs')) ?></a>
        <a href="<?= e($base) ?>auth/register.php?role=institution"><?= e(t('nav_schools')) ?></a>
        <?php if (is_logged_in()): ?>
          <a class="menu-only" href="<?= e(account_url($base)) ?>"><?= e(t('my_account')) ?></a>
        <?php else: ?>
          <a class="menu-only" href="<?= e($base) ?>auth/login.php"><?= e(t('login')) ?></a>
          <a class="menu-only" href="<?= e($base) ?>auth/register.php"><?= e(t('signup')) ?></a>
        <?php endif; ?>
      </nav>

      <div class="header-actions">
        <!-- BM | EN switch like the SRS mockup, the current language is the bold one.
             lang="" tells screen readers which language the label is in -->
        <a class="lang-switch" href="<?= e($langUrl) ?>" lang="<?= $otherLang ?>"
           aria-label="<?= e(t('lang_switch_aria')) ?>">
          <span class="<?= current_lang() === 'ms' ? 'is-current' : '' ?>">BM</span>
          <span class="lang-sep" aria-hidden="true">|</span>
          <span class="<?= current_lang() === 'en' ? 'is-current' : '' ?>">EN</span>
        </a>

        <!-- dark mode button, theme.js swaps the label + icon -->
        <button class="icon-button theme-toggle" type="button" data-theme-toggle aria-label="<?= e(t('theme_to_dark')) ?>">
          <?= icon('moon', 'icon icon-moon') ?>
          <?= icon('sun', 'icon icon-sun') ?>
        </button>

        <?php if (is_logged_in()): ?>
          <a class="btn btn-ghost hide-mobile" href="<?= e(account_url($base)) ?>"><?= e(t('my_account')) ?></a>
        <?php else: ?>
          <a class="btn btn-ghost hide-mobile" href="<?= e($base) ?>auth/login.php"><?= e(t('login')) ?></a>
        <?php endif; ?>
        <!-- the blue Subscribe button from the SRS header, it puts the monthly plan in the cart -->
        <button class="btn btn-primary hide-mobile" type="button" data-add-to-cart="<?= (int) monthly_plan_id() ?>"><?= e(t('subscribe')) ?></button>

        <!-- cart button, the number badge gets updated by cart.js -->
        <button class="cart-button" type="button" data-cart-open aria-label="<?= e(t('cart_label_n', 0)) ?>">
          <?= icon('bag') ?>
          <span class="cart-badge" data-cart-count hidden>0</span>
        </button>

        <!-- phones + tablets only: the ☰ button opens the nav links -->
        <button class="icon-button menu-button" type="button" data-menu-toggle
                aria-controls="main-nav" aria-expanded="false" aria-label="<?= e(t('menu_open')) ?>"
                data-label-open="<?= e(t('menu_open')) ?>" data-label-close="<?= e(t('menu_close')) ?>">
          <?= icon('menu') ?>
        </button>
      </div>
    </div>
  </header>
