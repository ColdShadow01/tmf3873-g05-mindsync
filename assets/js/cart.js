/*
  cart.js: the guest cart (add to cart, cart drawer, badge, toast) + anime.js animations
  owner: Vickson + Izzat (feature/public-ui)

  the real cart lives on the server in $_SESSION (public/api/cart.php).
  this file just talks to that api with fetch() and redraws the drawer,
  so nothing here needs a full page refresh.

  any button with data-add-to-cart="<pack id>" works, even cards that store.js draws later,
  because we listen for clicks on the whole document (event delegation).
*/

(function () {
  'use strict';

  var base = window.MINDSYNC_BASE || '';
  var CART_API = base + 'public/api/cart.php';
  var T = window.MINDSYNC_T || {}; // text in the current language, from lang.php
  var csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

  // only animate if anime.js loaded AND the user hasnt asked their device for less motion
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var canAnimate = typeof window.anime === 'function' && !reduceMotion;

  // grab the bits of the page we need
  var drawer = document.getElementById('cart-drawer');
  var overlay = document.querySelector('[data-cart-overlay]');
  var list = document.querySelector('[data-cart-list]');
  var emptyBox = document.querySelector('[data-cart-empty]');
  var foot = document.querySelector('[data-cart-foot]');
  var subtotalEl = document.querySelector('[data-cart-subtotal]');
  var shippingNote = document.querySelector('[data-shipping-note]');
  var toast = document.querySelector('[data-toast]');

  var lastFocused = null; // so we can put focus back where it was after closing the drawer
  var toastTimer = null;

  /* ---------- small helpers ---------- */

  function money(amount) {
    return 'RM' + Number(amount).toFixed(2);
  }

  // fill in %s / %d in a translated sentence, eg fill('Added %s', 'Physics Form 4')
  function fill(text, value) {
    return String(text).replace(/%[sd]/, value);
  }

  // turn < > & " ' into safe text before putting anything inside innerHTML (stops XSS)
  function escapeHtml(text) {
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  // talk to cart.php. no body = GET the cart, with body = POST an action
  function callCartApi(body) {
    var options = { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' };
    if (body) {
      options.method = 'POST';
      options.headers['Content-Type'] = 'application/json';
      options.headers['X-CSRF-Token'] = csrfToken;
      options.body = JSON.stringify(body);
    }

    return fetch(CART_API, options).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok) {
          throw new Error(data.error || T.generic_error);
        }
        return data;
      });
    });
  }

  /* ---------- drawing the cart ---------- */

  function renderCart(cart) {
    // badges (header + bottom tab bar)
    document.querySelectorAll('[data-cart-count]').forEach(function (badge) {
      badge.textContent = cart.count;
      badge.hidden = cart.count === 0;
    });
    document.querySelectorAll('.cart-button').forEach(function (btn) {
      btn.setAttribute('aria-label', cart.count === 1 ? T.cart_label_one : fill(T.cart_label_n, cart.count));
    });

    var isEmpty = cart.items.length === 0;
    emptyBox.hidden = !isEmpty;
    foot.hidden = isEmpty;

    // one <li> per item. everything from the server goes through escapeHtml first
    list.innerHTML = cart.items.map(function (item) {
      var isPlan = item.type === 'subscription';
      return (
        '<li class="cart-item">' +
          '<span class="pack-cover cat-' + escapeHtml(item.category) + '" aria-hidden="true">' + escapeHtml(item.code) + '</span>' +
          '<div>' +
            '<div class="cart-item-title">' + escapeHtml(item.title) + '</div>' +
            '<div class="cart-item-price">' + money(item.price) + ' ' + escapeHtml(isPlan ? T.per_month : T.each) + '</div>' +
            (isPlan
              ? ''
              : '<div class="qty">' +
                  '<button type="button" data-qty-change="-1" data-id="' + item.id + '" aria-label="' + escapeHtml(fill(T.one_less, item.title)) + '">' + svgMinus() + '</button>' +
                  '<span aria-live="polite">' + item.qty + '</span>' +
                  '<button type="button" data-qty-change="1" data-id="' + item.id + '" aria-label="' + escapeHtml(fill(T.one_more, item.title)) + '">' + svgPlus() + '</button>' +
                '</div>') +
          '</div>' +
          '<div>' +
            '<div class="cart-line-total">' + money(item.lineTotal) + '</div>' +
            '<button type="button" class="remove-link" data-remove="' + item.id + '">' + escapeHtml(T.remove) + '</button>' +
          '</div>' +
        '</li>'
      );
    }).join('');

    subtotalEl.textContent = money(cart.subtotal);

    // shipping message, rules from the business plan
    shippingNote.classList.toggle('is-free', cart.freeShipping);
    if (cart.packCount === 0) {
      shippingNote.textContent = T.ship_plan;
      shippingNote.classList.add('is-free');
    } else if (cart.freeShipping) {
      shippingNote.textContent = T.ship_free;
    } else {
      shippingNote.textContent = T.ship_more;
    }
  }

  function svgPlus() {
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>';
  }

  function svgMinus() {
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>';
  }

  /* ---------- animations (anime.js) ---------- */

  // the dot always flies to the cart button in the header (it's there on every screen size)
  function visibleCartTarget() {
    return document.querySelector('.cart-button');
  }

  // little blue dot flies from the add button to the cart, like the pack "dropping in"
  function flyToCart(fromEl) {
    var target = visibleCartTarget();
    if (!canAnimate || !fromEl || !target) {
      return Promise.resolve();
    }

    var start = fromEl.getBoundingClientRect();
    var end = target.getBoundingClientRect();

    var dot = document.createElement('div');
    dot.className = 'fly-dot';
    dot.style.left = (start.left + start.width / 2 - 7) + 'px';
    dot.style.top = (start.top + start.height / 2 - 7) + 'px';
    document.body.appendChild(dot);

    var moveX = (end.left + end.width / 2) - (start.left + start.width / 2);
    var moveY = (end.top + end.height / 2) - (start.top + start.height / 2);

    return anime({
      targets: dot,
      translateX: moveX,
      // goes up a bit first then down, so it looks like an arc instead of a straight line
      translateY: [
        { value: moveY < 0 ? moveY - 60 : -60, duration: 250, easing: 'easeOutQuad' },
        { value: moveY, duration: 300, easing: 'easeInQuad' }
      ],
      scale: [1, 0.6],
      duration: 550,
      easing: 'easeInOutQuad'
    }).finished.then(function () {
      dot.remove();
    });
  }

  // badge goes big then back, so you notice the number changed
  function bumpBadges() {
    if (!canAnimate) return;
    anime({
      targets: '[data-cart-count]:not([hidden])',
      scale: [1, 1.4, 1],
      duration: 400,
      easing: 'easeOutBack'
    });
  }

  function showToast(message, isError) {
    clearTimeout(toastTimer);
    toast.innerHTML = (isError ? '' : '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>') +
      '<span>' + escapeHtml(message) + '</span>';
    toast.classList.toggle('is-error', !!isError);
    toast.hidden = false;

    if (canAnimate) {
      anime({ targets: toast, opacity: [0, 1], translateY: [16, 0], translateX: ['-50%', '-50%'], duration: 250, easing: 'easeOutQuad' });
    }

    toastTimer = setTimeout(function () {
      toast.hidden = true;
    }, 2600);
  }

  /* ---------- open / close the drawer ---------- */

  function openDrawer() {
    lastFocused = document.activeElement;
    overlay.hidden = false;
    drawer.hidden = false;
    document.body.style.overflow = 'hidden'; // stop the page behind from scrolling

    if (canAnimate) {
      anime({ targets: overlay, opacity: [0, 1], duration: 200, easing: 'linear' });
      anime({ targets: drawer, translateX: ['100%', '0%'], duration: 320, easing: 'easeOutCubic' });
    }
    drawer.querySelector('[data-cart-close]').focus();
  }

  function closeDrawer() {
    if (drawer.hidden) return;

    var finish = function () {
      drawer.hidden = true;
      overlay.hidden = true;
      document.body.style.overflow = '';
      if (lastFocused) lastFocused.focus();
    };

    if (canAnimate) {
      anime({ targets: overlay, opacity: [1, 0], duration: 200, easing: 'linear' });
      anime({ targets: drawer, translateX: ['0%', '100%'], duration: 260, easing: 'easeInCubic' }).finished.then(finish);
    } else {
      finish();
    }
  }

  /* ---------- actions ---------- */

  function addToCart(packId, button) {
    // disable the button while waiting so a double tap doesnt add twice
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');

    callCartApi({ action: 'add', id: packId, qty: 1 })
      .then(function (cart) {
        renderCart(cart);
        showToast(fill(T.added, cart.added));
        return flyToCart(button);
      })
      .then(bumpBadges)
      .catch(function (err) {
        showToast(err.message, true);
      })
      .then(function () {
        button.disabled = false;
        button.removeAttribute('aria-busy');
      });
  }

  function changeCart(body) {
    callCartApi(body)
      .then(renderCart)
      .catch(function (err) {
        showToast(err.message, true);
      });
  }

  /* ---------- listen for clicks ---------- */

  document.addEventListener('click', function (event) {
    var addBtn = event.target.closest('[data-add-to-cart]');
    if (addBtn) {
      addToCart(Number(addBtn.getAttribute('data-add-to-cart')), addBtn);
      return;
    }

    if (event.target.closest('[data-cart-open]')) {
      openDrawer();
      return;
    }

    if (event.target.closest('[data-cart-close]') || event.target === overlay) {
      closeDrawer();
    }
  });

  // + / - / remove inside the drawer
  list.addEventListener('click', function (event) {
    var qtyBtn = event.target.closest('[data-qty-change]');
    if (qtyBtn) {
      var id = Number(qtyBtn.getAttribute('data-id'));
      var current = Number(qtyBtn.parentElement.querySelector('span').textContent);
      changeCart({ action: 'set', id: id, qty: current + Number(qtyBtn.getAttribute('data-qty-change')) });
      return;
    }

    var removeBtn = event.target.closest('[data-remove]');
    if (removeBtn) {
      changeCart({ action: 'remove', id: Number(removeBtn.getAttribute('data-remove')) });
    }
  });

  // esc closes the drawer, tab stays inside the drawer while its open
  document.addEventListener('keydown', function (event) {
    if (drawer.hidden) return;

    if (event.key === 'Escape') {
      closeDrawer();
      return;
    }

    if (event.key === 'Tab') {
      var focusable = drawer.querySelectorAll('a[href], button:not([disabled])');
      var visible = Array.prototype.filter.call(focusable, function (el) { return el.offsetParent !== null; });
      if (visible.length === 0) return;
      var first = visible[0];
      var last = visible[visible.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });

  // load whatever is already in the cart when the page opens
  callCartApi().then(renderCart).catch(function () {
    // if this fails the shop still works, the cart just starts looking empty
  });
})();
