/*
  store.js: browse packs + live search/filter on the storefront
  owner: Vickson + Izzat (feature/public-ui)

  how the live search works:
    1. you type / click a category / pick a form
    2. we wait 250ms after the last key (so we dont spam the server on every letter)
    3. fetch() public/api/packs.php?q=...&category=...&form=...
    4. the server sends json back and we redraw the cards. no page refresh at all
*/

(function () {
  'use strict';

  var base = window.MINDSYNC_BASE || '';
  var PACKS_API = base + 'public/api/packs.php';

  var T = window.MINDSYNC_T || {}; // text in the current language, from lang.php

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var canAnimate = typeof window.anime === 'function' && !reduceMotion;

  var filtersForm = document.querySelector('[data-filters]');
  var searchInput = document.querySelector('[data-search]');
  var grid = document.querySelector('[data-pack-grid]');
  var countText = document.querySelector('[data-result-count]');
  var emptyState = document.querySelector('[data-empty]');
  var clearBtn = document.querySelector('[data-clear-filters]');

  if (!grid) return; // this page has no catalogue

  // what the user picked right now
  var state = {
    q: searchInput.value.trim(),
    category: 'all',
    form: 0
  };

  var typingTimer = null;
  var skeletonTimer = null;
  var currentRequest = null; // so an old slow search cant overwrite a newer one

  /* ---------- helpers ---------- */

  function money(amount) {
    return 'RM' + Number(amount).toFixed(2);
  }

  function escapeHtml(text) {
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // "redox equilibrium, polymer" -> "Redox equilibrium, polymer"
  // fill in %s / %d in a translated sentence, eg fill('Showing %d packs', 5)
  function fill(text, value) {
    return String(text).replace(/%[sd]/, value);
  }

  // first letter big
  function capitalise(text) {
    return text.charAt(0).toUpperCase() + text.slice(1);
  }

  // escape first, THEN wrap the search words in <mark>, so the highlight cant be used for XSS
  function highlight(text, query) {
    var safe = escapeHtml(text);
    if (!query) return safe;
    var safeQuery = escapeHtml(query).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return safe.replace(new RegExp('(' + safeQuery + ')', 'gi'), '<mark>$1</mark>');
  }

  /* ---------- drawing ---------- */

  function cardHtml(pack, query) {
    return (
      '<article class="pack-card">' +
        '<div class="pack-top">' +
          '<span class="pack-cover cat-' + escapeHtml(pack.category) + '" aria-hidden="true">' + escapeHtml(pack.code) + '</span>' +
          '<div>' +
            '<h3>' + highlight(pack.title, query) + '</h3>' +
            '<p class="pack-meta">' + escapeHtml(pack.categoryLabel) + ' &middot; ' + escapeHtml(fill(T.form_n, Number(pack.form))) + '</p>' +
          '</div>' +
        '</div>' +
        '<p class="pack-topics">' + highlight(capitalise(pack.topics), query) + '</p>' +
        '<div class="pack-bottom">' +
          '<span class="pack-price">' + money(pack.price) + '</span>' +
          '<button class="btn btn-primary" type="button" data-add-to-cart="' + Number(pack.id) + '" ' +
            'aria-label="' + escapeHtml(fill(T.add_aria, pack.title)) + '">' + escapeHtml(T.add_to_cart) + '</button>' +
        '</div>' +
      '</article>'
    );
  }

  // grey placeholder cards while waiting (only if the server is slow, see loadPacks)
  function showSkeletons() {
    var html = '';
    for (var i = 0; i < 8; i++) {
      html += '<div class="skeleton" aria-hidden="true"></div>';
    }
    grid.innerHTML = html;
    emptyState.hidden = true;
  }

  function renderPacks(packs) {
    grid.innerHTML = packs.map(function (pack) {
      return cardHtml(pack, state.q);
    }).join('');

    emptyState.hidden = packs.length > 0;
    countText.textContent = packs.length === 1 ? T.showing_one : fill(T.showing_n, packs.length);

    // cards fade up one after another (stagger)
    if (canAnimate && packs.length > 0) {
      anime({
        targets: grid.children,
        opacity: [0, 1],
        translateY: [14, 0],
        delay: anime.stagger(35),
        duration: 350,
        easing: 'easeOutQuad'
      });
    }
  }

  /* ---------- talking to the server ---------- */

  function loadPacks() {
    // cancel the previous search if its still going
    if (currentRequest) currentRequest.abort();
    currentRequest = new AbortController();

    // only show skeletons if the answer takes more than 150ms, otherwise it just flickers
    clearTimeout(skeletonTimer);
    skeletonTimer = setTimeout(showSkeletons, 150);

    var params = new URLSearchParams({ q: state.q, category: state.category, form: state.form });

    fetch(PACKS_API + '?' + params.toString(), { signal: currentRequest.signal, headers: { 'Accept': 'application/json' } })
      .then(function (res) {
        if (!res.ok) throw new Error('Search failed');
        return res.json();
      })
      .then(function (data) {
        clearTimeout(skeletonTimer);
        renderPacks(data.packs);
      })
      .catch(function (err) {
        if (err.name === 'AbortError') return; // we cancelled it ourselves, thats fine
        clearTimeout(skeletonTimer);
        grid.innerHTML = '';
        countText.textContent = T.load_failed;
      });
  }

  /* ---------- buttons that look like toggles (chips + form switch) ---------- */

  // only one button in a group can be "pressed"
  function pressOnly(groupSelector, pressedButton) {
    document.querySelectorAll(groupSelector).forEach(function (btn) {
      btn.setAttribute('aria-pressed', btn === pressedButton ? 'true' : 'false');
    });
  }

  /* ---------- events ---------- */

  // typing: wait a bit, then search
  searchInput.addEventListener('input', function () {
    clearTimeout(typingTimer);
    typingTimer = setTimeout(function () {
      state.q = searchInput.value.trim();
      loadPacks();
    }, 250);
  });

  // pressing enter shouldnt reload the page, we already search live
  filtersForm.addEventListener('submit', function (event) {
    event.preventDefault();
    clearTimeout(typingTimer);
    state.q = searchInput.value.trim();
    loadPacks();
  });

  document.querySelectorAll('[data-category]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      state.category = chip.getAttribute('data-category');
      pressOnly('[data-category]', chip);
      loadPacks();
    });
  });

  document.querySelectorAll('[data-form]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      state.form = Number(btn.getAttribute('data-form'));
      pressOnly('[data-form]', btn);
      loadPacks();
    });
  });

  clearBtn.addEventListener('click', function () {
    searchInput.value = '';
    state = { q: '', category: 'all', form: 0 };
    pressOnly('[data-category]', document.querySelector('[data-category="all"]'));
    pressOnly('[data-form]', document.querySelector('[data-form="0"]'));
    loadPacks();
    searchInput.focus();
  });

  // hero text slides in once when the page opens
  if (canAnimate) {
    anime({
      // .hero-visual not .pack-preview, because the pack is tilted with css transform and anime would undo that
      targets: ['.hero-copy > *', '.hero-visual'],
      opacity: [0, 1],
      translateY: [18, 0],
      delay: anime.stagger(70),
      duration: 450,
      easing: 'easeOutQuad'
    });
  }

  // first load: show all packs
  loadPacks();
})();
