<?php
/*
  MindSync - public storefront (landing page)
  owner: Vickson + Izzat (feature/public-ui)

  layout follows UI-01 "Landing Page" in our SRS (section 4.1, figure 4.1.2):
    hero -> how it works -> plans, plus the single pack catalogue under it (needed for the prototype)

  what a guest can do here:
    - see what mindsync is (hero + how it works + plans)
    - browse single packs by category, with live search/filter (store.js + public/api/packs.php)
    - add packs or the monthly plan to the cart (cart.js + public/api/cart.php)
    - press checkout -> public/checkout.php sends guests to auth/register.php
    - switch english / bahasa melayu (lang.php) and light / dark mode (theme.js)

  all the words come from t('...') in public/includes/lang.php, not typed here directly.
*/

$base = '';
$loadStoreJs = true; // footer.php loads store.js only on pages that have the catalogue

require_once __DIR__ . '/public/includes/bootstrap.php';
require_once __DIR__ . '/public/includes/packs_data.php';
require_once __DIR__ . '/public/includes/header.php';

// the monthly plan and the school bulk plan come from the database (or the sample data)
$monthly = find_pack(monthly_plan_id());
$bulk = find_pack_by_type('bulk');
$bulkPrice = $bulk ? $bulk['price'] : 22;
?>

<main id="main">

  <!-- ============ HERO ============ -->
  <section class="hero" id="top">
    <div class="container hero-inner">
      <div class="hero-copy">
        <p class="promo-chip"><?= icon('tag') ?> <?= e(t('promo')) ?></p>
        <h1><?= e(t('hero_title_1')) ?><br><span class="text-blue"><?= e(t('hero_title_2')) ?></span></h1>
        <p class="lead"><?= e(t('hero_lead')) ?></p>

        <div class="hero-actions">
          <button class="btn btn-primary btn-lg" type="button" data-add-to-cart="<?= (int) $monthly['id'] ?>">
            <?= e(t('hero_subscribe')) ?>
          </button>
          <a class="btn btn-secondary btn-lg" href="#packs"><?= e(t('hero_single')) ?></a>
        </div>

        <ul class="hero-points">
          <li><?= icon('check') ?> <?= e(t('point_delivery')) ?></li>
          <li><?= icon('check') ?> <?= e(t('point_pause')) ?></li>
          <li><?= icon('check') ?> <?= e(t('point_replace')) ?></li>
        </ul>
      </div>

      <!--
        the picture on the right is just html/css (no image file):
        a blue-to-teal panel with the printed pocket pack and a phone showing the same note,
        like the hero in the SRS mockup
      -->
      <div class="hero-visual" aria-hidden="true">
        <div class="pack-preview">
          <div class="pack-preview-head">
            <img class="pack-preview-logo" src="assets/img/logo-icon.png" alt="" width="34" height="34">
            <div>
              <strong><?= e(t('preview_subject')) ?></strong>
              <small><?= e(t('preview_pack')) ?></small>
            </div>
          </div>
          <p class="pack-preview-chapter"><?= e(t('preview_chapter')) ?></p>
          <div class="note-block note-key">
            <span class="note-label"><?= e(t('block_key')) ?></span>
            <?= e(t('preview_key')) ?>
          </div>
          <div class="note-block note-formula">
            <span class="note-label"><?= e(t('block_formula')) ?></span>
            <span class="formula">Q = mcθ</span>
          </div>
          <div class="note-block note-mistake">
            <span class="note-label"><?= e(t('block_mistake')) ?></span>
            <?= e(t('preview_mistake')) ?>
          </div>
        </div>

        <!-- the phone: same chapter, opened in the browser -->
        <div class="phone-mock">
          <span class="phone-notch"></span>
          <p class="phone-title"><?= e(t('preview_chapter')) ?></p>
          <div class="note-block note-formula"><span class="formula">Q = mcθ</span></div>
          <div class="note-block note-check">
            <span class="note-label"><?= e(t('block_check')) ?></span>
            <?= e(t('preview_check')) ?>
          </div>
          <span class="phone-line"></span>
          <span class="phone-line short"></span>
        </div>
      </div>
    </div>
  </section>

  <!-- ============ HOW IT WORKS (right under the hero, same as the SRS) ============ -->
  <section class="section section-tight" id="how" aria-labelledby="how-title">
    <div class="container">
      <h2 class="mini-title" id="how-title"><?= e(t('how_title')) ?></h2>
      <ol class="steps">
        <li>
          <span class="step-icon"><?= icon('card') ?></span>
          <div>
            <h3><?= e(t('step1_title')) ?></h3>
            <p><?= e(t('step1_text')) ?></p>
          </div>
        </li>
        <li>
          <span class="step-icon"><?= icon('book') ?></span>
          <div>
            <h3><?= e(t('step2_title')) ?></h3>
            <p><?= e(t('step2_text')) ?></p>
          </div>
        </li>
        <li>
          <span class="step-icon"><?= icon('package') ?></span>
          <div>
            <h3><?= e(t('step3_title')) ?></h3>
            <p><?= e(t('step3_text')) ?></p>
          </div>
        </li>
      </ol>
    </div>
  </section>

  <!-- ============ PLANS ============ -->
  <section class="section section-tint" id="plans" aria-labelledby="plans-title">
    <div class="container">
      <div class="section-head">
        <h2 id="plans-title"><?= e(t('plans_title')) ?></h2>
        <p><?= e(t('plans_sub')) ?></p>
      </div>

      <div class="plan-grid">
        <article class="plan-card plan-featured">
          <div class="plan-head">
            <h3><?= e(t('plan_monthly')) ?></h3>
            <span class="plan-tag"><?= e(t('most_popular')) ?></span>
          </div>
          <p class="plan-price"><strong>RM<?= e(number_format($monthly['price'])) ?></strong> <?= e(t('per_month')) ?></p>
          <p class="plan-note"><?= e(t('plan_monthly_note')) ?></p>
          <ul class="tick-list">
            <li><?= icon('check') ?> <?= e(t('monthly_tick_1')) ?></li>
            <li><?= icon('check') ?> <?= e(t('monthly_tick_2')) ?></li>
            <li><?= icon('check') ?> <?= e(t('monthly_tick_3')) ?></li>
            <li><?= icon('check') ?> <?= e(t('monthly_tick_4')) ?></li>
          </ul>
          <button class="btn btn-primary btn-block" type="button" data-add-to-cart="<?= (int) $monthly['id'] ?>"><?= e(t('subscribe')) ?></button>
        </article>

        <article class="plan-card">
          <div class="plan-head"><h3><?= e(t('plan_single')) ?></h3></div>
          <p class="plan-price"><strong>RM14.90</strong> <?= e(t('per_pack')) ?></p>
          <p class="plan-note"><?= e(t('plan_single_note')) ?></p>
          <ul class="tick-list">
            <li><?= icon('check') ?> <?= e(t('single_tick_1')) ?></li>
            <li><?= icon('check') ?> <?= e(t('single_tick_2')) ?></li>
            <li><?= icon('check') ?> <?= e(t('single_tick_3')) ?></li>
          </ul>
          <a class="btn btn-secondary btn-block" href="#packs"><?= e(t('buy_pack')) ?></a>
        </article>

        <article class="plan-card">
          <div class="plan-head"><h3><?= e(t('plan_school')) ?></h3></div>
          <p class="plan-price"><strong>RM<?= e(number_format($bulkPrice)) ?></strong> <?= e(t('per_student')) ?></p>
          <p class="plan-note"><?= e(t('plan_school_note')) ?></p>
          <ul class="tick-list">
            <li><?= icon('check') ?> <?= e(t('school_tick_1')) ?></li>
            <li><?= icon('check') ?> <?= e(t('school_tick_2')) ?></li>
            <li><?= icon('check') ?> <?= e(t('school_tick_3')) ?></li>
            <li><?= icon('check') ?> <?= e(t('school_tick_4')) ?></li>
          </ul>
          <a class="btn btn-secondary btn-block" href="auth/register.php?role=institution"><?= e(t('register_school')) ?></a>
        </article>
      </div>
    </div>
  </section>

  <!-- ============ CATALOGUE (browse + live search) ============ -->
  <section class="section" id="packs" aria-labelledby="packs-title">
    <div class="container">
      <div class="section-head">
        <h2 id="packs-title"><?= e(t('packs_title')) ?></h2>
        <p><?= e(t('packs_sub')) ?></p>
      </div>

      <!-- the form still works without js (it just reloads), but store.js stops the reload and searches live -->
      <form class="filters" data-filters action="index.php#packs" method="get" role="search">
        <div class="search-field">
          <label class="sr-only" for="pack-search"><?= e(t('search_label')) ?></label>
          <?= icon('search') ?>
          <input id="pack-search" name="q" type="search" placeholder="<?= e(t('search_ph')) ?>"
                 autocomplete="off" maxlength="60" data-search>
        </div>

        <div class="chip-row" role="group" aria-label="<?= e(t('category')) ?>">
          <button class="chip" type="button" data-category="all" aria-pressed="true"><?= e(t('all')) ?></button>
          <?php foreach (PACK_CATEGORIES as $key): ?>
            <button class="chip" type="button" data-category="<?= e($key) ?>" aria-pressed="false">
              <span class="chip-dot cat-<?= e($key) ?>" aria-hidden="true"></span><?= e(category_label($key)) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="segmented" role="group" aria-label="<?= e(t('form')) ?>">
          <button type="button" data-form="0" aria-pressed="true"><?= e(t('all_forms')) ?></button>
          <button type="button" data-form="4" aria-pressed="false"><?= e(t('form_n', 4)) ?></button>
          <button type="button" data-form="5" aria-pressed="false"><?= e(t('form_n', 5)) ?></button>
        </div>
      </form>

      <p class="result-count" data-result-count aria-live="polite"></p>

      <!-- store.js fills this grid with cards -->
      <div class="pack-grid" data-pack-grid></div>

      <div class="empty-state" data-empty hidden>
        <span class="empty-icon"><?= icon('search', 'icon icon-lg') ?></span>
        <p><?= e(t('empty')) ?></p>
        <button class="btn btn-secondary" type="button" data-clear-filters><?= e(t('clear_filters')) ?></button>
      </div>

      <noscript>
        <p class="empty-state"><?= e(t('noscript')) ?></p>
      </noscript>
    </div>
  </section>

</main>

<?php require_once __DIR__ . '/public/includes/footer.php'; ?>
