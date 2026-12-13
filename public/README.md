# Public Storefront & Responsive UI (feature/public-ui)

Owners: Vickson + Izzat. Folders: `index.php`, `assets/`, `public/`.

## How to run it locally

1. Clone the group repo into `C:\xampp\htdocs\tmf3873-g05-mindsync` and copy `config/db.example.php` to `config/db.php`.
2. Start Apache + MySQL in XAMPP and import `database/mindsync.sql`.
3. Open http://localhost/tmf3873-g05-mindsync/ in Chrome.

The packs come from Wan's `products` table. If `config/db.php` is missing, it uses the sample packs in `public/includes/packs_data.php` instead.

## File map (what each file does)

| File | What it does |
|---|---|
| `index.php` | The storefront page, laid out like UI-01 in our SRS (figure 4.1.2): hero, how it works, plans, then the single pack catalogue (search, category chips, Form 4/5 switch). All text comes from `t('...')`. |
| `assets/img/logo-*.png`, `favicon.png` | Our official logo, cut out of the business plan: the app icon, the "MindSync" wordmark, and a light wordmark for dark mode. |
| `public/includes/bootstrap.php` | Loads Wan's `config/auth_guard.php` (secure session, `e()` for XSS, `csrf_token()` / `verify_csrf()`), loads `lang.php`, and adds `rm()` (money format), `is_logged_in()` and `account_url()`. |
| `public/includes/lang.php` | English + Bahasa Melayu word lists. `t('key')` gives the text in the current language. `js_strings()` passes the JS text to the browser. |
| `public/lang.php` | The EN/BM button goes here. Saves the language in the session and goes back to the same page (only local paths, so it can't be used as an open redirect). |
| `public/includes/packs_data.php` | Reads Wan's `products` table with `$pdo` and turns each row into a pack (`db_row_to_pack()`). The subject chip (Sciences, Mathematics...) comes from the pack name (`subject_info()`), because the table has no subject column. `monthly_plan_id()` finds the monthly plan. Falls back to sample data if there is no `config/db.php`. `filter_packs()` searches both languages. |
| `public/includes/header.php` / `footer.php` | Shared top bar (logo, nav, BM \| EN switch, dark mode button, Subscribe, cart, menu button on phones), footer, sticky "RM29 / month · Subscribe" bar on phones, cart drawer and toast. Other pages can reuse them with `$base = '../';`. |
| `public/includes/icons.php` | SVG icons (so we don't use emoji) and `brand_logo()`, which prints the official logo. |
| `public/api/packs.php` | Live search API. Returns JSON in the current language. Example: `public/api/packs.php?q=redox&category=sciences&form=5` |
| `public/api/cart.php` | Guest cart API. The cart is stored in `$_SESSION['cart']` as `[pack id => qty]`. Prices always come from the server. |
| `public/checkout.php` | The Checkout button goes here. Guests go to `auth/register.php`, logged-in users go to `checkout/index.php`, and an empty cart goes back to the shop. |
| `assets/css/style.css` | All styling. Mobile first, breakpoints at 600px and 1024px. Colours are from SRS section 4.1.1. Every colour is a variable, and `[data-theme="dark"]` swaps them for dark mode. |
| `assets/js/theme.js` | Dark mode button (remembers the choice in `localStorage`, the first visit follows the phone/PC setting) and the menu button on phones. |
| `assets/js/store.js` | Live search and filter. Uses `fetch()` with no page reload, waits 250ms after typing, highlights matches and fades cards in with anime.js. |
| `assets/js/cart.js` | Add to cart, the cart drawer, +/− quantity, badge and toast. anime.js runs the fly-to-cart dot, the badge bump and the drawer slide. |
| `docs/screenshots/` | Screenshots of every view (desktop/tablet/phone, light/dark, EN/BM, search, cart). |

## Demo talking points (rubric)

- **Matches our SRS**: same layout as UI-01 (figure 4.1.2): promo chip, "Short notes. Big marks." hero with the pack + phone picture, How it works under it, the 3 plan cards, the BM | EN switch, and the sticky Subscribe bar on phones. Uses the official logo from the business plan.
- **Responsive**: CSS grid and flexbox. Phones get 1 column, a menu button and a sticky Subscribe bar, tablets 2 columns, desktop 3–4 columns with a top nav. No sideways scrolling down to 320px.
- **Browse by category**: chips for Sciences, Mathematics, Languages, Humanities and Commerce (each with its own colour), plus a Form 4 / Form 5 switch.
- **Live search (no refresh)**: `store.js` → `fetch('public/api/packs.php?...')` → JSON → redraw the cards. An `AbortController` cancels an old search if you keep typing. Works in both languages, e.g. "integration" or "pengamiran" both find Add Maths Form 5.
- **Add to cart + anime.js**: a dot flies from the button into the cart, the badge bumps and the drawer slides in. All animation turns off if the device has "reduce motion" switched on.
- **Checkout as a guest → `auth/register.php`**: done in `public/checkout.php`. The cart stays in the session, so it's still there after registering.
- **BM / English switch**: the BM | EN button in the header. The whole page, the search results, the cart drawer and the error messages all change. `<html lang>` changes too, for screen readers.
- **Dark mode**: the moon/sun button. Saved in the browser, and there's no white flash on load because a tiny script in `<head>` sets the theme before the CSS draws the page.
- **Security**:
  - Every echo goes through `htmlspecialchars` (`e()`), and the JS escapes HTML before using `innerHTML`, which stops XSS.
  - The search query never goes into SQL (the SELECT has no user input), which stops SQL injection.
  - The cart POST needs a CSRF token.
  - Cart prices are read on the server, so a user can't change the price in devtools.
  - The language switch only redirects back to our own site.

## Notes for the team

- **Wan (database)**: the storefront now reads your `products` table through `$pdo`, no schema change needed. `Single Pack` rows are the catalogue, `Monthly Plan` is the Subscribe button, `Bulk Plan` sets the schools price. Two optional ideas: more `Single Pack` rows in the seed (only 4 now, so the catalogue looks thin in the demo), and a `subject_category` column if you'd rather not have us guess it from the name.
- **Bryan (auth)**: login should set `$_SESSION['user_id']`. After register or login, if `$_SESSION['after_login'] === 'checkout'` (or `?next=checkout`), send the user to `checkout/index.php`. The guest cart is still in `$_SESSION['cart']`. If you want your pages in BM too, include `public/includes/bootstrap.php` and use `t('...')`.
- **Amreen (checkout)**: read `$_SESSION['cart']` (`product_id => qty`, the same ids as the `products` table, so you can save them straight into `order_items`) and get prices with `find_pack($id)` from `public/includes/packs_data.php`. Shipping is free when there are 2 or more single packs.
- **Everyone**: if your page uses our `header.php` / `footer.php`, include `config/auth_guard.php` as normal. There is only one `e()` now (Wan's), so there's no "Cannot redeclare e()" crash.

## Integration with main (Izzat)

What changed when Vickson's storefront was moved into the group repo:

| Change | Why |
|---|---|
| `bootstrap.php` uses `config/auth_guard.php` instead of its own session and `e()` | Both files declared `e()`, so any page that loaded both crashed with "Cannot redeclare e()". The group rule is to always use auth_guard. |
| `load_packs_from_db()` uses `$pdo` and the `products` table | Wan's repo has `products` + PDO, not `packs` + mysqli. Before this change the shop silently showed sample data, so cart ids didn't match the database. |
| `$pdo` is put back in `$GLOBALS` | If db.php is first loaded inside our function, `$pdo` would only be local and a teammate's later `require_once` would not get it. |
| Hard-coded pack id `99` replaced with `monthly_plan_id()` | The monthly plan is id `1` in the database. |
| Schools plan price comes from the `Bulk Plan` row | So admin price changes (Farid's CRUD) show on the storefront. |
| `cart.php` uses `verify_csrf()` | Same CSRF helper as the rest of the group. |
| "My account" goes to `admin/` for admins | `account_url()` reads `$_SESSION['role']`. |

Tested on PHP 8.3 + MariaDB with `database/mindsync.sql`: live search (no reload), category/form filters, BM search ("fizik"), add to cart, CSRF rejection (403), server-side prices, guest checkout → `auth/register.php?next=checkout`, open-redirect block on the language switch, sample fallback without `config/db.php`, and a page that loads `db.php` + `auth_guard.php` before our header.

## AI usage log (for the separate AI report)

We used **Claude (Anthropic, through Claude Code)** a lot for this part, including the UI design, and we are fine saying so.

| # | What I asked | What Claude did | What I checked / changed |
|---|---|---|---|
| 1 | Build the public storefront (part 2) from our task list and SRS, using the ui-ux-pro-max design guide so it doesn't look generic, coded simply with comments. | Assist with the designs of the layout (hero with a mini pack preview, category chips, pack cards, plans, how it works), and picked the type scale and spacing from our SRS colours. | Tested on XAMPP at phone, tablet and desktop sizes. Checked the prices against our business plan. |
| 2 | Live search, guest cart and anime.js animations. | Wrote `store.js`, `cart.js` and the two JSON APIs, with CSRF and XSS protection. | Tried searches, filters, the empty state, the cart quantity limits and the guest checkout redirect. |

| 3 (Izzat) | Merge Vickson's storefront into the group repo (`coldshadow01/tmf3873-g05-mindsync`) and make it work with Wan's database and auth_guard. | Found the `e()` clash and the `packs`/`products` mismatch, rewrote `bootstrap.php` and `load_packs_from_db()`, replaced the hard-coded plan id, tested every flow. | Ran it on XAMPP with `mindsync.sql`, checked each user flow in Chrome, read every changed function so I can explain it. |

I went through each file so I can explain it in the demo.
