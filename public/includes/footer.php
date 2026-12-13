<?php
/*
  footer.php: bottom of every public page.
  also holds the stuff that floats over the page: the cart drawer, the toast message
  and the bottom tab bar for phones.
*/
$base = $base ?? '';
?>
  <footer class="site-footer">
    <div class="container footer-inner">
      <div class="footer-brand">
        <a class="brand brand-footer" href="<?= e($base) ?>index.php" aria-label="<?= e(t('home_aria')) ?>">
          <?= brand_logo($base) ?>
        </a>
        <p><strong><?= e(t('footer_tagline')) ?></strong><br><?= e(t('footer_about')) ?></p>
      </div>
      <nav class="footer-links" aria-label="<?= e(t('footer_nav')) ?>">
        <a href="<?= e($base) ?>index.php#packs"><?= e(t('link_single')) ?></a>
        <a href="<?= e($base) ?>index.php#plans"><?= e(t('link_plans')) ?></a>
        <a href="<?= e($base) ?>auth/register.php?role=institution"><?= e(t('link_schools')) ?></a>
        <a href="<?= e($base) ?>auth/login.php"><?= e(t('login')) ?></a>
      </nav>
    </div>
    <div class="container footer-bottom">
      <small>&copy; <?= date('Y') ?> <?= e(t('footer_copy')) ?></small>
    </div>
  </footer>

  <!-- phones + tablets only: the sticky "RM29 / month  [Subscribe]" bar at the bottom, same as the SRS mobile mockup -->
  <div class="sticky-cta">
    <div>
      <strong><?= e(t('sticky_price')) ?></strong>
      <small><?= e(t('sticky_note')) ?></small>
    </div>
    <button class="btn btn-primary" type="button" data-add-to-cart="<?= (int) monthly_plan_id() ?>"><?= e(t('subscribe')) ?></button>
  </div>

  <!-- the cart drawer. hidden until you press a cart button -->
  <div class="drawer-overlay" data-cart-overlay hidden></div>
  <aside class="cart-drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-title" hidden>
    <div class="drawer-head">
      <h2 id="cart-title"><?= e(t('cart_title')) ?></h2>
      <button class="icon-button" type="button" data-cart-close aria-label="<?= e(t('cart_close')) ?>"><?= icon('x') ?></button>
    </div>

    <div class="drawer-body">
      <ul class="cart-list" data-cart-list></ul>

      <div class="cart-empty" data-cart-empty>
        <span class="empty-icon"><?= icon('bag', 'icon icon-lg') ?></span>
        <p><?= e(t('cart_empty')) ?></p>
        <a class="btn btn-secondary" href="<?= e($base) ?>index.php#packs" data-cart-close><?= e(t('browse_packs')) ?></a>
      </div>
    </div>

    <div class="drawer-foot" data-cart-foot hidden>
      <p class="shipping-note" data-shipping-note></p>
      <div class="cart-total">
        <span><?= e(t('subtotal')) ?></span>
        <strong data-cart-subtotal>RM0.00</strong>
      </div>
      <a class="btn btn-primary btn-block" href="<?= e($base) ?>public/checkout.php">
        <?= e(t('checkout')) ?> <?= icon('arrow') ?>
      </a>
      <?php if (!is_logged_in()): ?>
        <p class="fine-print"><?= e(t('cart_fine')) ?></p>
      <?php endif; ?>
    </div>
  </aside>

  <!-- small message that pops up after adding something. aria-live so screen readers read it out -->
  <div class="toast" data-toast role="status" aria-live="polite" hidden></div>

  <!-- anime.js does the animations (cart fly, badge bump, cards fading in) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/animejs/3.2.2/anime.min.js"></script>
  <script>
    // tells the js files where the project root is (so fetch() urls work from any page)
    // and gives them the text in the current language (english or BM)
    window.MINDSYNC_BASE = <?= json_encode($base) ?>;
    window.MINDSYNC_T = <?= json_encode(js_strings(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="<?= e($base) ?>assets/js/theme.js"></script>
  <script src="<?= e($base) ?>assets/js/cart.js"></script>
  <?php if (!empty($loadStoreJs)): ?>
    <script src="<?= e($base) ?>assets/js/store.js"></script>
  <?php endif; ?>
</body>
</html>
