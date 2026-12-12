<?php
/*
  lang.php: english / bahasa melayu text for the storefront.

  how it works:
    - the chosen language is saved in $_SESSION['lang'] ('en' or 'ms'), english by default
    - the BM / EN button in the header goes to public/lang.php which changes it
    - in the pages we never type text directly, we call t('key') and it picks the right one
    - js gets its own small list through js_strings() (see footer.php)

  to add a new sentence: add the same key in BOTH 'en' and 'ms' below.
*/

const SUPPORTED_LANGS = ['en', 'ms'];

function current_lang()
{
    $lang = $_SESSION['lang'] ?? 'en';
    return in_array($lang, SUPPORTED_LANGS, true) ? $lang : 'en';
}

// t('nav_packs') -> "Packs" or "Pek". extra values replace %s / %d, eg t('form_n', 4)
function t($key, ...$values)
{
    $strings = lang_strings();
    $lang = current_lang();
    $text = $strings[$lang][$key] ?? $strings['en'][$key] ?? $key;
    return $values ? vsprintf($text, $values) : $text;
}

// the bits the javascript needs (cart messages, search results text, etc)
function js_strings()
{
    $keys = [
        'added', 'showing_one', 'showing_n', 'load_failed', 'add_to_cart', 'add_aria',
        'each', 'per_month', 'remove', 'one_less', 'one_more', 'ship_plan', 'ship_free',
        'ship_more', 'cart_label_one', 'cart_label_n', 'generic_error', 'form_n',
        'theme_to_dark', 'theme_to_light',
    ];
    $out = [];
    foreach ($keys as $key) {
        $out[$key] = t($key);
    }
    return $out;
}

function lang_strings()
{
    return [
        'en' => [
            // head + header
            'meta_description' => 'Pocket-sized SPM revision packs for Form 4 and 5, printed and on your phone. KSSM notes checked by teachers and top scorers.',
            'page_title'      => 'MindSync | Short notes. Big marks.',
            'skip'            => 'Skip to content',
            'home_aria'       => 'MindSync home',
            'nav_main'        => 'Main',
            'nav_packs'       => 'Packs',
            'nav_plans'       => 'Plans',
            'nav_how'         => 'How it works',
            'login'           => 'Log in',
            'signup'          => 'Sign up',
            'my_account'      => 'My account',
            'lang_switch'     => 'BM',
            'lang_switch_aria' => 'Tukar ke Bahasa Melayu',
            'theme_to_dark'   => 'Switch to dark mode',
            'theme_to_light'  => 'Switch to light mode',

            // hero
            'eyebrow'         => 'SPM Form 4 & 5 · KSSM syllabus',
            'hero_title_1'    => 'Short notes.',
            'hero_title_2'    => 'Big marks.',
            'hero_lead'       => 'KSSM-aligned SPM notes for Form 4 & 5: a printed pocket pack every month plus the same notes on any phone or laptop browser.',
            'hero_subscribe'  => 'Subscribe · RM29/month',
            'hero_single'     => 'Try a single pack · RM14.90',
            'promo'           => 'Launch promo · First 100 subscribers pay RM19 for month one',
            'point_delivery'  => 'Checked by teachers & top SPM scorers',
            'point_pause'     => 'No download needed',
            'point_replace'   => 'Pause or cancel online',
            'preview_subject' => 'Physics · Form 4',
            'preview_chapter' => '4.2 Specific heat capacity',
            'block_key'       => 'Key concept',
            'block_formula'   => 'Formula',
            'block_mistake'   => 'Common mistake',
            'block_check'     => 'Quick check',
            'preview_key'     => 'Heat needed to raise 1 kg of a substance by 1 °C.',
            'preview_mistake' => 'Using mass in grams. Convert first: 500 g = 0.5 kg.',
            'preview_check'   => 'Heat to warm 2 kg of water from 30 °C to 80 °C?',
            'preview_app'     => 'Same notes in the app',

            // catalogue
            'packs_title'     => 'Browse single packs',
            'packs_sub'       => 'One subject, one form, RM14.90. Free shipping when you get 2 or more.',
            'search_label'    => 'Search packs',
            'search_ph'       => 'Search subject or chapter',
            'category'        => 'Category',
            'all'             => 'All',
            'cat_sciences'    => 'Sciences',
            'cat_mathematics' => 'Mathematics',
            'cat_languages'   => 'Languages',
            'cat_humanities'  => 'Humanities',
            'cat_commerce'    => 'Commerce',
            'form'            => 'Form',
            'all_forms'       => 'All forms',
            'form_n'          => 'Form %d',
            'empty'           => 'No packs match that search.',
            'clear_filters'   => 'Clear filters',
            'noscript'        => 'Turn on JavaScript to search and add packs to your cart.',

            // plans
            'plans_title'     => 'Pick how you want to revise',
            'plans_sub'       => 'Every plan uses the same teacher-checked notes.',
            'most_popular'    => 'Most popular',
            'plan_monthly'    => 'Monthly',
            'per_month'       => '/ month',
            'plan_monthly_note' => 'First month RM19 for the first 100 subscribers',
            'monthly_tick_1'  => '1 printed pocket pack every month',
            'monthly_tick_2'  => 'Full web app access',
            'monthly_tick_3'  => 'Delivery included',
            'monthly_tick_4'  => 'Pause or cancel before the billing date',
            'subscribe'       => 'Subscribe',
            'plan_single'     => 'Single pack',
            'per_pack'        => '/ pack',
            'plan_single_note' => 'Pick from 10 SPM subjects',
            'single_tick_1'   => 'One subject, one-off',
            'single_tick_2'   => 'No subscription needed',
            'single_tick_3'   => 'Free shipping for 2 or more packs',
            'browse_packs'    => 'Browse packs',
            'plan_school'     => 'Schools & tuition centres',
            'per_student'     => '/ student / month',
            'plan_school_note' => 'Bulk plan for schools',
            'school_tick_1'   => '30 or more students',
            'school_tick_2'   => 'Group accounts for students',
            'school_tick_3'   => 'One consolidated delivery',
            'register_school' => 'Request bulk plan',
            'school_tick_4' => 'Invoice with bank transfer',
            'buy_pack' => 'Buy a pack',
            'nav_schools' => 'For schools',
            'sticky_price' => 'RM29 / month',
            'sticky_note' => 'Delivery included',
            'menu_open' => 'Open menu',
            'menu_close' => 'Close menu',
            'preview_pack' => 'Pocket pack · Nov 2026',

            // how it works
            'how_title'       => 'How it works',
            'step1_title'     => 'Subscribe & pay',
            'step1_text'      => 'FPX online banking, e-wallet or debit/credit card.',
            'step2_title'     => 'Revise instantly',
            'step2_text'      => 'Notes open in any browser right after payment.',
            'step3_title'     => 'Get your pocket pack',
            'step3_text'      => 'Dispatched in the first week of every month. 2–3 working days in Sarawak.',

            // footer + tab bar
            'footer_tagline'  => 'Short notes. Big marks.',
            'footer_about'    => 'SPM revision packs for Form 4 and 5, from Kuching, Sarawak.',
            'footer_nav'      => 'Footer',
            'link_single'     => 'Single packs',
            'link_plans'      => 'Plans and pricing',
            'link_schools'    => 'For schools',
            'footer_copy'     => 'MindSync Sdn. Bhd. (registration pending). TMF3973 prototype, group G05.',
            'tab_nav'         => 'Quick',
            'tab_home'        => 'Home',
            'tab_packs'       => 'Packs',
            'tab_cart'        => 'Cart',
            'tab_account'     => 'Account',

            // cart drawer
            'cart_title'      => 'Your cart',
            'cart_close'      => 'Close cart',
            'cart_empty'      => 'Your cart is empty.',
            'subtotal'        => 'Subtotal',
            'checkout'        => 'Checkout',
            'cart_fine'       => "You'll create a free account first. Your cart is saved.",
            'cart_label_one'  => 'Open cart, 1 item',
            'cart_label_n'    => 'Open cart, %d items',

            // messages used by js
            'added'           => 'Added %s',
            'showing_one'     => 'Showing 1 pack',
            'showing_n'       => 'Showing %d packs',
            'load_failed'     => 'Could not load packs. Check your connection and try again.',
            'add_to_cart'     => 'Add to cart',
            'add_aria'        => 'Add %s to cart',
            'each'            => 'each',
            'remove'          => 'Remove',
            'one_less'        => 'One less %s',
            'one_more'        => 'One more %s',
            'ship_plan'       => 'Delivery is included with the monthly plan.',
            'ship_free'       => 'You get free shipping on your packs.',
            'ship_more'       => 'Add 1 more pack for free shipping. Shipping is worked out at checkout.',
            'generic_error'   => 'Something went wrong. Please try again.',

            // api errors
            'err_session'     => 'Your session expired. Refresh the page and try again.',
            'err_no_pack'     => 'That pack does not exist.',
            'err_bad_request' => 'Bad request.',
        ],

        'ms' => [
            'meta_description' => 'Pek ulang kaji SPM bersaiz poket untuk Tingkatan 4 dan 5, bercetak dan dalam telefon anda. Nota KSSM disemak oleh guru dan pelajar cemerlang SPM.',
            'page_title'      => 'MindSync | Nota ringkas. Markah tinggi.',
            'skip'            => 'Langkau ke kandungan',
            'home_aria'       => 'Laman utama MindSync',
            'nav_main'        => 'Utama',
            'nav_packs'       => 'Pek',
            'nav_plans'       => 'Pelan',
            'nav_how'         => 'Cara ia berfungsi',
            'login'           => 'Log masuk',
            'signup'          => 'Daftar',
            'my_account'      => 'Akaun saya',
            'lang_switch'     => 'EN',
            'lang_switch_aria' => 'Switch to English',
            'theme_to_dark'   => 'Tukar ke mod gelap',
            'theme_to_light'  => 'Tukar ke mod cerah',

            'eyebrow'         => 'SPM Tingkatan 4 & 5 · Sukatan KSSM',
            'hero_title_1'    => 'Nota ringkas.',
            'hero_title_2'    => 'Markah tinggi.',
            'hero_lead'       => 'Nota SPM Tingkatan 4 & 5 mengikut KSSM: pek poket bercetak setiap bulan serta nota yang sama dalam pelayar telefon atau komputer riba.',
            'hero_subscribe'  => 'Langgan · RM29/bulan',
            'hero_single'     => 'Cuba satu pek · RM14.90',
            'promo'           => 'Promosi pelancaran · 100 pelanggan pertama bayar RM19 untuk bulan pertama',
            'point_delivery'  => 'Disemak oleh guru & pelajar cemerlang SPM',
            'point_pause'     => 'Tiada muat turun diperlukan',
            'point_replace'   => 'Tangguh atau batal dalam talian',
            'preview_subject' => 'Fizik · Tingkatan 4',
            'preview_chapter' => '4.2 Muatan haba tentu',
            'block_key'       => 'Konsep utama',
            'block_formula'   => 'Formula',
            'block_mistake'   => 'Kesilapan lazim',
            'block_check'     => 'Semakan pantas',
            'preview_key'     => 'Haba untuk menaikkan suhu 1 kg bahan sebanyak 1 °C.',
            'preview_mistake' => 'Guna jisim dalam gram. Tukar dahulu: 500 g = 0.5 kg.',
            'preview_check'   => 'Haba untuk memanaskan 2 kg air dari 30 °C ke 80 °C?',
            'preview_app'     => 'Nota yang sama dalam aplikasi',

            'packs_title'     => 'Pilih pek tunggal',
            'packs_sub'       => 'Satu subjek, satu tingkatan, RM14.90. Penghantaran percuma untuk 2 pek atau lebih.',
            'search_label'    => 'Cari pek',
            'search_ph'       => 'Cari subjek atau bab',
            'category'        => 'Kategori',
            'all'             => 'Semua',
            'cat_sciences'    => 'Sains',
            'cat_mathematics' => 'Matematik',
            'cat_languages'   => 'Bahasa',
            'cat_humanities'  => 'Kemanusiaan',
            'cat_commerce'    => 'Perdagangan',
            'form'            => 'Tingkatan',
            'all_forms'       => 'Semua tingkatan',
            'form_n'          => 'Tingkatan %d',
            'empty'           => 'Tiada pek yang sepadan dengan carian itu.',
            'clear_filters'   => 'Kosongkan penapis',
            'noscript'        => 'Hidupkan JavaScript untuk mencari dan menambah pek ke troli anda.',

            'plans_title'     => 'Pilih cara anda mahu mengulang kaji',
            'plans_sub'       => 'Setiap pelan menggunakan nota yang sama yang disemak oleh guru.',
            'most_popular'    => 'Paling popular',
            'plan_monthly'    => 'Bulanan',
            'per_month'       => '/ bulan',
            'plan_monthly_note' => 'Bulan pertama RM19 untuk 100 pelanggan pertama',
            'monthly_tick_1'  => '1 pek poket bercetak setiap bulan',
            'monthly_tick_2'  => 'Akses penuh aplikasi web',
            'monthly_tick_3'  => 'Termasuk penghantaran',
            'monthly_tick_4'  => 'Tangguh atau batal sebelum tarikh bil',
            'subscribe'       => 'Langgan',
            'plan_single'     => 'Pek tunggal',
            'per_pack'        => '/ pek',
            'plan_single_note' => 'Pilih daripada 10 subjek SPM',
            'single_tick_1'   => 'Satu subjek, sekali beli',
            'single_tick_2'   => 'Tidak perlu melanggan',
            'single_tick_3'   => 'Penghantaran percuma untuk 2 pek atau lebih',
            'browse_packs'    => 'Lihat pek',
            'plan_school'     => 'Sekolah & pusat tuisyen',
            'per_student'     => '/ pelajar / bulan',
            'plan_school_note' => 'Pelan pukal untuk sekolah',
            'school_tick_1'   => '30 orang pelajar atau lebih',
            'school_tick_2'   => 'Akaun berkumpulan untuk pelajar',
            'school_tick_3'   => 'Satu penghantaran gabungan',
            'register_school' => 'Mohon pelan pukal',
            'school_tick_4' => 'Invois dengan pindahan bank',
            'buy_pack' => 'Beli pek',
            'nav_schools' => 'Untuk sekolah',
            'sticky_price' => 'RM29 / bulan',
            'sticky_note' => 'Termasuk penghantaran',
            'menu_open' => 'Buka menu',
            'menu_close' => 'Tutup menu',
            'preview_pack' => 'Pek poket · Nov 2026',

            'how_title'       => 'Cara ia berfungsi',
            'step1_title'     => 'Langgan & bayar',
            'step1_text'      => 'Perbankan dalam talian FPX, e-dompet atau kad debit/kredit.',
            'step2_title'     => 'Ulang kaji serta-merta',
            'step2_text'      => 'Nota boleh dibuka dalam mana-mana pelayar sebaik sahaja selepas pembayaran.',
            'step3_title'     => 'Terima pek poket anda',
            'step3_text'      => 'Dihantar pada minggu pertama setiap bulan. 2–3 hari bekerja di Sarawak.',

            'footer_tagline'  => 'Nota ringkas. Markah tinggi.',
            'footer_about'    => 'Pek ulang kaji SPM untuk Tingkatan 4 dan 5, dari Kuching, Sarawak.',
            'footer_nav'      => 'Pautan bawah',
            'link_single'     => 'Pek tunggal',
            'link_plans'      => 'Pelan dan harga',
            'link_schools'    => 'Untuk sekolah',
            'footer_copy'     => 'MindSync Sdn. Bhd. (pendaftaran dalam proses). Prototaip TMF3973, kumpulan G05.',
            'tab_nav'         => 'Pantas',
            'tab_home'        => 'Utama',
            'tab_packs'       => 'Pek',
            'tab_cart'        => 'Troli',
            'tab_account'     => 'Akaun',

            'cart_title'      => 'Troli anda',
            'cart_close'      => 'Tutup troli',
            'cart_empty'      => 'Troli anda kosong.',
            'subtotal'        => 'Jumlah kecil',
            'checkout'        => 'Teruskan ke pembayaran',
            'cart_fine'       => 'Anda perlu mendaftar akaun percuma dahulu. Troli anda akan disimpan.',
            'cart_label_one'  => 'Buka troli, 1 item',
            'cart_label_n'    => 'Buka troli, %d item',

            'added'           => '%s telah ditambah',
            'showing_one'     => 'Menunjukkan 1 pek',
            'showing_n'       => 'Menunjukkan %d pek',
            'load_failed'     => 'Pek tidak dapat dimuatkan. Semak sambungan internet anda dan cuba lagi.',
            'add_to_cart'     => 'Tambah ke troli',
            'add_aria'        => 'Tambah %s ke troli',
            'each'            => 'setiap satu',
            'remove'          => 'Buang',
            'one_less'        => 'Kurangkan satu %s',
            'one_more'        => 'Tambah satu lagi %s',
            'ship_plan'       => 'Penghantaran sudah termasuk dalam pelan bulanan.',
            'ship_free'       => 'Anda mendapat penghantaran percuma untuk pek anda.',
            'ship_more'       => 'Tambah 1 lagi pek untuk penghantaran percuma. Kos penghantaran dikira semasa pembayaran.',
            'generic_error'   => 'Berlaku ralat. Sila cuba lagi.',

            'err_session'     => 'Sesi anda telah tamat. Muat semula halaman dan cuba lagi.',
            'err_no_pack'     => 'Pek itu tidak wujud.',
            'err_bad_request' => 'Permintaan tidak sah.',
        ],
    ];
}
