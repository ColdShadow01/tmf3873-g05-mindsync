/*
  admin.js: light / dark switch for the admin pages
  owner: Farid (feature/admin-analytics)
  the theme is saved in the browser. if the public site (theme.js) saves it under a
  different key than 'mindsync-theme', change KEY below so both sides share one choice.
*/
(function () {
  'use strict';
  var KEY = 'mindsync-theme';
  var button = document.querySelector('[data-theme-toggle]');
  if (!button) return;

  button.addEventListener('click', function () {
    var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem(KEY, next); } catch (e) { /* private mode: it just will not be remembered */ }
  });
})();
