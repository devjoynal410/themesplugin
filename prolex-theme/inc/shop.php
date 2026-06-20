<?php
/**
 * Prolex Shop — Product Showcase only.
 * Real cart/checkout/auth/orders handled by "Themes Plugin Cart and Checkout" plugin.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* Custom Post Type: prolex_product (showcase only) */
add_action('init', function () {
    register_post_type('prolex_product', [
        'labels' => [
            'name' => __('Products', 'prolex'),
            'singular_name' => __('Product', 'prolex'),
            'add_new_item' => __('Add New Product', 'prolex'),
            'menu_name' => __('Products', 'prolex'),
        ],
        'public' => true,
        'has_archive' => 'shop',
        'menu_icon' => 'dashicons-products',
        'menu_position' => 6,
        'supports' => ['title','editor','thumbnail','excerpt'],
        'rewrite' => ['slug' => 'product'],
        'show_in_rest' => true,
    ]);
    register_taxonomy('product_cat', 'prolex_product', [
        'labels' => ['name' => __('Categories', 'prolex')],
        'hierarchical' => true,
        'show_in_rest' => true,
        'rewrite' => ['slug' => 'category'],
    ]);
});

/* Product Meta */
/* Auto-flush rewrite rules on theme activation so /product/{slug}/ works without manual Settings → Permalinks save */
add_action('after_switch_theme', function () {
    if (function_exists('flush_rewrite_rules')) {
        flush_rewrite_rules(false);
    }
});

add_action('add_meta_boxes', function () {
    add_meta_box('prolex_product_meta', __('Product Details', 'prolex'), function ($post) {
        wp_nonce_field('prolex_product_meta', 'prolex_product_nonce');
        $price = get_post_meta($post->ID, '_prolex_price', true);
        $old   = get_post_meta($post->ID, '_prolex_old_price', true);
        $badge = get_post_meta($post->ID, '_prolex_badge', true);
        $feat  = get_post_meta($post->ID, '_prolex_features', true);
        $buy   = get_post_meta($post->ID, '_prolex_buy_url', true);
        $tag   = get_post_meta($post->ID, '_prolex_tagline', true);
        $prob  = get_post_meta($post->ID, '_prolex_problems', true);
        $bene  = get_post_meta($post->ID, '_prolex_benefits', true);
        $steps = get_post_meta($post->ID, '_prolex_steps', true);
        $faqs  = get_post_meta($post->ID, '_prolex_faqs', true);
        $revs  = get_post_meta($post->ID, '_prolex_reviews', true);
        $tiers = get_post_meta($post->ID, '_prolex_tiers',   true);
        $lic   = get_post_meta($post->ID, '_prolex_license_term', true);
        $lic_custom = get_post_meta($post->ID, '_prolex_license_term_custom', true);
        $dl    = get_post_meta($post->ID, '_prolex_download_url', true);
        $pool  = get_post_meta($post->ID, '_prolex_license_pool', true);
        $yearly = get_post_meta($post->ID, '_prolex_is_yearly', true);
        $period = get_post_meta($post->ID, '_prolex_license_period_days', true);
        if ($period === '') $period = $yearly ? 365 : '';
        $stock_total = get_post_meta($post->ID, '_prolex_stock_total', true);
        $stock_sold  = get_post_meta($post->ID, '_prolex_stock_sold',  true);
        $stock_label = get_post_meta($post->ID, '_prolex_stock_label', true);
        ?>
        <p><label><strong>Price (৳):</strong><br><input type="text" name="prolex_price" value="<?php echo esc_attr($price); ?>" style="width:100%"></label></p>
        <p><label><strong>Old Price (৳):</strong><br><input type="text" name="prolex_old_price" value="<?php echo esc_attr($old); ?>" style="width:100%"></label></p>
        <p><label><strong>Badge:</strong><br><input type="text" name="prolex_badge" value="<?php echo esc_attr($badge); ?>" style="width:100%" placeholder="Bestseller"></label></p>
        <p><label><strong>License Term:</strong><br>
            <select name="prolex_license_term" style="width:100%">
                <?php $opts = [
                    ''         => '— Auto (default: 1 Year License) —',
                    '1year'    => '1 Year License (Lifetime Updates included)',
                    '6months'  => '6 Months License',
                    'lifetime' => 'Lifetime License',
                    'custom'   => 'Custom (নিচের ফিল্ডে লিখুন)',
                ];
                foreach ($opts as $k => $v) {
                    printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($lic, $k, false), esc_html($v));
                } ?>
            </select>
        </label></p>
        <p><label><strong>Custom License Term Text:</strong><br><input type="text" name="prolex_license_term_custom" value="<?php echo esc_attr($lic_custom); ?>" style="width:100%" placeholder="যেমন: 3 Years License"></label>
        <br><small style="color:#666">শুধু “Custom” সিলেক্ট করলে এই টেক্সট দেখানো হবে।</small></p>
        <p><label><strong>Buy URL (e.g. /pricing/):</strong><br><input type="text" name="prolex_buy_url" value="<?php echo esc_attr($buy); ?>" style="width:100%" placeholder="/pricing/"></label></p>
        <p><label><strong>Features (one per line):</strong><br><textarea name="prolex_features" rows="6" style="width:100%"><?php echo esc_textarea($feat); ?></textarea></label></p>
        <hr style="margin:18px 0">
        <p><label><strong>Tagline (Hero subtitle):</strong><br><input type="text" name="prolex_tagline" value="<?php echo esc_attr($tag); ?>" style="width:100%" placeholder="এক লাইনে প্রোডাক্ট পরিচিতি"></label></p>
        <p><label><strong>Problems সমাধান (one per line):</strong><br><textarea name="prolex_problems" rows="4" style="width:100%" placeholder="Nulled প্লাগইন ব্যবহার করে সাইট হ্যাক হওয়ার ভয়?"><?php echo esc_textarea($prob); ?></textarea></label></p>
        <p><label><strong>Benefits (one per line, format: <code>icon | title</code>):</strong><br><textarea name="prolex_benefits" rows="4" style="width:100%" placeholder="🛡 | ১০০% Original License&#10;🔄 | লাইফটাইম আপডেট"><?php echo esc_textarea($bene); ?></textarea></label></p>
        <p><label><strong>Steps (one per line, format: <code>icon | title | description</code>):</strong><br><textarea name="prolex_steps" rows="4" style="width:100%" placeholder="⬇ | অর্ডার করুন | WhatsApp বা সাইট থেকে অর্ডার করুন"><?php echo esc_textarea($steps); ?></textarea></label></p>
        <p><label><strong>FAQ (one per line, format: <code>প্রশ্ন || উত্তর</code>):</strong><br><textarea name="prolex_faqs" rows="6" style="width:100%" placeholder="এটা কি অরিজিনাল? || হ্যাঁ, ১০০% অরিজিনাল।"><?php echo esc_textarea($faqs); ?></textarea></label></p>
        <p><label><strong>Reviews/Testimonials (one per line, format: <code>নাম | পদ/Role | রিভিউ টেক্সট</code>):</strong><br><textarea name="prolex_reviews" rows="5" style="width:100%" placeholder="রাফসান আহমেদ | WordPress Developer | অর্ডারের ২০ মিনিটেই সাইটে অ্যাক্টিভ করে দিয়েছে — ঝামেলামুক্ত।"><?php echo esc_textarea($revs); ?></textarea></label></p>
        <p><label><strong>Pricing Tiers (one per line, format: <code>sites | price | label | popular(y/n)</code>):</strong><br><textarea name="prolex_tiers" rows="4" style="width:100%" placeholder="1 | 500 | ১ সাইট | n&#10;5 | 1750 | ৫ সাইট | y&#10;10 | 3000 | ১০ সাইট | n&#10;20 | 5000 | ২০ সাইট | n"><?php echo esc_textarea($tiers); ?></textarea><br><small style="color:#666">খালি রাখলে base price থেকে auto-calculate হবে (১ সাইট=base, ৫=×৩.৫, ১০=×৬, ২০=×১০)। Unlimited প্যাকেজ নেই।</small></label></p>
        <p class="description" style="color:#666;font-size:12px">খালি রাখলে theme default content দেখাবে। প্রতিটি ফিল্ড আলাদা ভাবে override করতে পারেন।</p>
        <hr style="margin:18px 0">
        <p style="margin:0 0 6px;font-weight:600;font-size:13px;color:#7c2d12">⚠ Limited Stock / Scarcity Notice</p>
        <p style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin:0 0 6px">
            <label style="flex:1;min-width:120px"><strong>Total Stock (sites):</strong><br><input type="number" min="0" name="prolex_stock_total" value="<?php echo esc_attr($stock_total); ?>" style="width:100%" placeholder="যেমন 100"></label>
            <label style="flex:1;min-width:120px"><strong>Sold so far:</strong><br><input type="number" min="0" name="prolex_stock_sold" value="<?php echo esc_attr($stock_sold); ?>" style="width:100%" placeholder="0"></label>
            <label style="flex:2;min-width:180px"><strong>Custom Notice (optional):</strong><br><input type="text" name="prolex_stock_label" value="<?php echo esc_attr($stock_label); ?>" style="width:100%" placeholder="স্টক সীমিত — শেষ হওয়ার আগে অর্ডার করুন"></label>
        </p>
        <p style="margin:0;color:#666;font-size:12px">Total Stock খালি/০ রাখলে scarcity notice দেখানো হবে না। Sold বাড়লে progress bar ও remaining count স্বয়ংক্রিয়ভাবে update হবে।</p>
        <hr style="margin:18px 0">
        <p><label><strong>📥 Download URL (Fulfillment):</strong><br><input type="url" name="prolex_download_url" value="<?php echo esc_attr($dl); ?>" style="width:100%" placeholder="https://example.com/files/plugin.zip"></label><br><small style="color:#666">অর্ডার complete হলে ইমেইলে এই লিঙ্ক পাঠানো হবে।</small></p>
        <p><label><input type="checkbox" name="prolex_is_yearly" value="1" <?php checked($yearly, '1'); ?>> <strong>📅 Yearly product (মেয়াদ-ভিত্তিক)</strong></label><br><small style="color:#666">টিক দিলে এই পণ্যটি Yearly Clients তালিকায় ট্র্যাক হবে এবং অর্ডারে মেয়াদ-শেষের তারিখ স্বয়ংক্রিয়ভাবে সেট হবে।</small></p>
        <p><label><strong>⏳ License Period (days):</strong><br><input type="number" name="prolex_license_period_days" min="1" value="<?php echo esc_attr($period); ?>" style="width:120px" placeholder="365"></label> <small style="color:#666">খালি/০ রাখলে Yearly হলে ৩৬৫ দিন ধরা হবে।</small></p>
        <p style="padding:10px 12px;background:#fff7ed;border-left:3px solid #ff6a00;border-radius:4px;font-size:13px;color:#7c2d12;margin-top:10px"><strong>লাইসেন্স কী লাগবে না।</strong> আমাদের টিম দূর থেকে ক্লায়েন্টের সাইটে লাইসেন্স একটিভ করে দেয় — তাই অর্ডারে শুধু Website URL ও মেয়াদ ট্র্যাক করা হয়।</p>
        <?php
    }, 'prolex_product', 'normal', 'high');
});
add_action('save_post_prolex_product', function ($post_id) {
    if (!isset($_POST['prolex_product_nonce']) || !wp_verify_nonce($_POST['prolex_product_nonce'], 'prolex_product_meta')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $simple_text = ['prolex_price','prolex_old_price','prolex_badge','prolex_buy_url','prolex_tagline','prolex_license_term','prolex_license_term_custom','prolex_download_url','prolex_stock_label'];
    $multiline   = ['prolex_features','prolex_problems','prolex_benefits','prolex_steps','prolex_faqs','prolex_reviews','prolex_tiers','prolex_license_pool'];
    foreach ($simple_text as $k) {
        if (isset($_POST[$k])) {
            $val = sanitize_text_field(wp_unslash($_POST[$k]));
            if (in_array($k, ['prolex_price','prolex_old_price'], true)) {
                $val = (string) prolex_price_to_int($val);
                if ($val === '0') $val = '';
            }
            if ($k === 'prolex_download_url') {
                $val = esc_url_raw($val);
            }
            update_post_meta($post_id, '_'.$k, $val);
        }
    }
    foreach ($multiline as $k) {
        if (isset($_POST[$k])) {
            $val = sanitize_textarea_field(wp_unslash($_POST[$k]));
            update_post_meta($post_id, '_'.$k, $val);
        }
    }
    update_post_meta($post_id, '_prolex_is_yearly', !empty($_POST['prolex_is_yearly']) ? '1' : '');
    $days = isset($_POST['prolex_license_period_days']) ? max(0, (int) $_POST['prolex_license_period_days']) : 0;
    update_post_meta($post_id, '_prolex_license_period_days', $days ? (string) $days : '');
    $st_total = isset($_POST['prolex_stock_total']) ? max(0, (int) $_POST['prolex_stock_total']) : 0;
    $st_sold  = isset($_POST['prolex_stock_sold'])  ? max(0, (int) $_POST['prolex_stock_sold'])  : 0;
    update_post_meta($post_id, '_prolex_stock_total', $st_total ? (string) $st_total : '');
    update_post_meta($post_id, '_prolex_stock_sold',  $st_sold  ? (string) $st_sold  : '');
});

/**
 * Currency symbol — fully dynamic. Site owner can change via:
 *   1. Customizer theme_mod 'prolex_currency_symbol'
 *   2. Filter 'prolex_currency_symbol'
 *   3. Child theme's prolex_child_get('currency_symbol') if defined.
 */
function prolex_currency_symbol() {
    $sym = '';
    if (function_exists('prolex_child_get')) {
        $sym = (string) prolex_child_get('currency_symbol', '');
    }
    if ($sym === '') {
        $sym = (string) get_theme_mod('prolex_currency_symbol', '৳');
    }
    $sym = apply_filters('prolex_currency_symbol', $sym);
    /* Hardening: dedupe accidental "৳৳" / "$$" / "৳ ৳" inputs from
     * Customizer or child theme that doubled the symbol. */
    $sym = trim( (string) $sym );
    if ( $sym === '' ) { $sym = '৳'; }
    // collapse repeated identical glyphs at start (handles "৳৳", "$$", "৳ ৳")
    $first = mb_substr( $sym, 0, 1, 'UTF-8' );
    while ( mb_strlen( $sym, 'UTF-8' ) > 1 && mb_substr( $sym, 1, 1, 'UTF-8' ) === $first ) {
        $sym = mb_substr( $sym, 1, null, 'UTF-8' );
    }
    return $sym;
}

/**
 * Convert a stored / user-entered price string to a clean integer.
 * Handles: leading currency (৳, $, €, £, ₹), thousands separators (, .), spaces,
 * and Bangla / Arabic-Indic digits.
 */
function prolex_price_to_int($val) {
    if ($val === null || $val === '') return 0;
    $s = (string) $val;
    // Map Bangla digits → western.
    $s = strtr($s, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']);
    // Keep only digits (drops currency, separators, spaces, letters).
    $s = preg_replace('/[^0-9]/u', '', $s);
    return $s === '' ? 0 : (int) $s;
}

/**
 * Format an int / mixed price for display: "৳1,200" (or current currency).
 * Pass `true` as second arg to render in Bangla numerals.
 */
function prolex_format_price($val, $bangla = true) {
    $n = prolex_price_to_int($val);
    if ($n <= 0) return '';
    $formatted = number_format($n);
    if ($bangla) {
        $formatted = strtr($formatted, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']);
    }
    return prolex_currency_symbol() . $formatted;
}

/**
 * Return clean numeric price (int). Strips any currency symbol stored historically.
 * Templates can pass this to number_format() or prolex_format_price() safely.
 */
function prolex_get_price($id)     { return prolex_price_to_int(get_post_meta($id, '_prolex_price', true)); }
function prolex_get_old_price($id) { return prolex_price_to_int(get_post_meta($id, '_prolex_old_price', true)); }
function prolex_get_badge($id)     { return get_post_meta($id, '_prolex_badge', true); }
function prolex_get_buy_url($id)   {
    $u = (string) get_post_meta($id, '_prolex_buy_url', true);
    if ( $u === '' ) { return get_permalink($id); }
    // Self-heal: if the stored buy URL points at a wa.me link, force it to the
    // current site WhatsApp number from theme settings. Legacy data on this
    // site shipped with `8801919052411` (wrong number) — swap to the
    // configured one so a single typo in post meta can't leak through.
    if ( stripos( $u, 'wa.me/' ) !== false || stripos( $u, 'whatsapp.com/send' ) !== false ) {
        $configured = '';
        if ( function_exists( 'prolex_child_get' ) ) {
            $configured = (string) prolex_child_get( 'whatsapp', '' );
        }
        if ( $configured === '' ) {
            $configured = (string) get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' );
        }
        $right_digits = preg_replace( '/[^0-9]/', '', $configured );
        if ( $right_digits ) {
            $u = preg_replace( '#(wa\.me/)\d+#', '$1' . $right_digits, $u );
            $u = preg_replace( '#(phone=)\d+#', '$1' . $right_digits, $u );
        }
    }
    return $u;
}

/**
 * License term — per-product dynamic field with smart auto default.
 * Returns: [ 'key' => '1year|lifetime|...', 'label' => 'Human text', 'short' => 'short pill text' ]
 * Admin can override via meta box (Product Details → License Term).
 */
function prolex_get_license_term( $id ) {
    $key    = (string) get_post_meta( $id, '_prolex_license_term', true );
    $custom = trim( (string) get_post_meta( $id, '_prolex_license_term_custom', true ) );

    // v3.10.89 — explicit "Lifetime License" in the product title is authoritative,
    // even if stale meta says otherwise. Prevents "1 Year" badge on a Lifetime title.
    $title_l = strtolower( (string) get_the_title( $id ) );
    if ( strpos( $title_l, 'lifetime license' ) !== false ) {
        $key = 'lifetime';
    }

    // Auto-detect when admin hasn't picked anything
    if ( $key === '' ) {
        $title = strtolower( get_the_title( $id ) );
        $cats  = get_the_terms( $id, 'product_cat' );
        $cat_names = '';
        if ( $cats && ! is_wp_error( $cats ) ) {
            $cat_names = strtolower( implode( ' ', wp_list_pluck( $cats, 'name' ) ) );
        }
        $haystack = $title . ' ' . $cat_names;
        if ( strpos( $haystack, 'lifetime' ) !== false
            || preg_match( '/\b(kadence|astra|generatepress|blocksy)\b/', $haystack ) ) {
            $key = 'lifetime';
        } else {
            $key = '1year';
        }
    }

    $map = [
        '1year'    => [ 'label' => '1 Year License', 'short' => '১ বছর লাইসেন্স' ],
        '6months'  => [ 'label' => '6 Months License', 'short' => '৬ মাস লাইসেন্স' ],
        'lifetime' => [ 'label' => 'Lifetime License', 'short' => 'লাইফটাইম লাইসেন্স' ],
        'custom'   => [ 'label' => $custom !== '' ? $custom : '1 Year License', 'short' => $custom !== '' ? $custom : '১ বছর লাইসেন্স' ],
    ];
    $row = $map[ $key ] ?? $map['1year'];
    return [
        'key'   => $key,
        'label' => $row['label'],
        'short' => $row['short'],
    ];
}

/** Pretty pill HTML used across templates. */
function prolex_license_term_pill( $id, $class = 'ps-pill ps-pill--sm' ) {
    $t = prolex_get_license_term( $id );
    $icon = $t['key'] === 'lifetime' ? '♾' : '⏱';
    return sprintf(
        '<span class="%s prolex-lic prolex-lic--%s">%s %s</span>',
        esc_attr( $class ),
        esc_attr( $t['key'] ),
        esc_html( $icon ),
        esc_html( $t['short'] )
    );
}

function prolex_get_features($id)  {
    if ( function_exists('prolex_acf_get') ) {
        $acf = prolex_acf_get('prolex_acf_features', $id);
        if ( is_array($acf) ) {
            $out = [];
            foreach ($acf as $row) { $t = is_array($row) ? trim((string)($row['text'] ?? '')) : trim((string)$row); if ($t !== '') $out[] = $t; }
            if ($out) return $out;
        }
    }
    return array_filter(array_map('trim', explode("\n", (string) get_post_meta($id, '_prolex_features', true))));
}

/* ------------------------------------------------------------------
 * Editable content getters — parse pipe/double-pipe delimited meta.
 * Empty meta → empty array → template falls back to default content.
 * ----------------------------------------------------------------- */
function prolex_get_tagline($id) {
    return (string) get_post_meta($id, '_prolex_tagline', true);
}
function prolex_get_problems($id) {
    if ( function_exists('prolex_acf_get') ) {
        $acf = prolex_acf_get('prolex_acf_problems', $id);
        if ( is_array($acf) ) {
            $out = [];
            foreach ($acf as $row) { $t = is_array($row) ? trim((string)($row['text'] ?? '')) : trim((string)$row); if ($t !== '') $out[] = $t; }
            if ($out) return $out;
        }
    }
    $raw = (string) get_post_meta($id, '_prolex_problems', true);
    return array_values(array_filter(array_map('trim', explode("\n", $raw))));
}
function prolex_get_benefits($id) {
    if ( function_exists('prolex_acf_get') ) {
        $acf = prolex_acf_get('prolex_acf_benefits', $id);
        if ( is_array($acf) ) {
            $out = [];
            foreach ($acf as $row) {
                $title = trim((string)($row['title'] ?? ''));
                if ($title === '') continue;
                $out[] = [ 'icon' => trim((string)($row['icon'] ?? '✓')) ?: '✓', 'title' => $title ];
            }
            if ($out) return $out;
        }
    }
    $raw = (string) get_post_meta($id, '_prolex_benefits', true);
    $out = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = array_map('trim', explode('|', $line, 2));
        $out[] = [ 'icon' => $parts[0] ?? '✓', 'title' => $parts[1] ?? $parts[0] ];
    }
    return $out;
}
function prolex_get_steps($id) {
    if ( function_exists('prolex_acf_get') ) {
        $acf = prolex_acf_get('prolex_acf_steps', $id);
        if ( is_array($acf) ) {
            $out = []; $i = 1;
            foreach ($acf as $row) {
                $title = trim((string)($row['title'] ?? ''));
                if ($title === '') continue;
                $out[] = [
                    'i'     => (string) $i,
                    'icon'  => trim((string)($row['icon'] ?? '✓')) ?: '✓',
                    'title' => $title,
                    'desc'  => trim((string)($row['desc'] ?? '')),
                ];
                $i++;
            }
            if ($out) return $out;
        }
    }
    $raw = (string) get_post_meta($id, '_prolex_steps', true);
    $out = [];
    $i = 1;
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = array_map('trim', explode('|', $line, 3));
        $out[] = [
            'i'     => (string) $i,
            'icon'  => $parts[0] ?? '✓',
            'title' => $parts[1] ?? '',
            'desc'  => $parts[2] ?? '',
        ];
        $i++;
    }
    return $out;
}
function prolex_get_faqs($id) {
    if ( function_exists('prolex_acf_get') ) {
        $acf = prolex_acf_get('prolex_acf_faqs', $id);
        if ( is_array($acf) ) {
            $out = [];
            foreach ($acf as $row) {
                $q = trim((string)($row['question'] ?? ''));
                $a = trim((string)($row['answer'] ?? ''));
                if ($q !== '' && $a !== '') $out[] = [ 'q' => $q, 'a' => $a ];
            }
            if ($out) return $out;
        }
    }
    $raw = (string) get_post_meta($id, '_prolex_faqs', true);
    $out = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '||') === false) continue;
        list($q, $a) = array_map('trim', explode('||', $line, 2));
        if ($q !== '' && $a !== '') $out[] = [ 'q' => $q, 'a' => $a ];
    }
    return $out;
}
function prolex_get_reviews($id) {
    if ( function_exists('prolex_acf_get') ) {
        $acf = prolex_acf_get('prolex_acf_reviews', $id);
        if ( is_array($acf) ) {
            $out = [];
            foreach ($acf as $row) {
                $n = trim((string)($row['name'] ?? ''));
                $t = trim((string)($row['text'] ?? ''));
                if ($n === '' || $t === '') continue;
                $out[] = [ 'n' => $n, 'r' => trim((string)($row['role'] ?? '')), 't' => $t ];
            }
            if ($out) return $out;
        }
    }
    $raw = (string) get_post_meta($id, '_prolex_reviews', true);
    $out = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = array_map('trim', explode('|', $line, 3));
        if (count($parts) < 3) continue;
        $out[] = [ 'n' => $parts[0], 'r' => $parts[1], 't' => $parts[2] ];
    }
    return $out;
}
function prolex_get_tiers($id) {
    if ( function_exists('prolex_acf_get') ) {
        $acf = prolex_acf_get('prolex_acf_tiers', $id);
        if ( is_array($acf) ) {
            $out = [];
            foreach ($acf as $row) {
                $label = trim((string)($row['label'] ?? ''));
                if ($label === '') continue;
                $out[] = [
                    'sites'   => (int) prolex_price_to_int($row['sites'] ?? 0),
                    'price'   => (int) prolex_price_to_int($row['price'] ?? 0),
                    'label'   => $label,
                    'popular' => ! empty( $row['popular'] ),
                    'old'     => (int) prolex_price_to_int($row['old'] ?? 0),
                ];
            }
            if ($out) return $out;
        }
    }
    $raw = (string) get_post_meta($id, '_prolex_tiers', true);
    $out = [];
    foreach (explode("\n", $raw) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $parts = array_map('trim', explode('|', $line, 4));
        if (count($parts) < 3) continue;
        $sites = (int) prolex_price_to_int($parts[0]);
        $price = (int) prolex_price_to_int($parts[1]);
        $label = $parts[2];
        $pop   = isset($parts[3]) && strtolower($parts[3]) === 'y';
        $out[] = [
            'sites'   => $sites,
            'price'   => $price,
            'label'   => $label,
            'popular' => $pop,
            'old'     => $sites > 1 ? $price * 0 : 0, // old computed in template
        ];
    }
    return $out;
}

/**
 * One-time migration: clean stored prices that contain currency symbols / Bangla digits.
 * Runs once per theme version so it self-heals after upgrade without admin action.
 */
add_action('admin_init', function () {
    $flag = 'prolex_price_cleanup_v3414';
    if (get_option($flag) === 'yes') return;
    if (!current_user_can('manage_options')) return;
    $q = new WP_Query([
        'post_type'      => 'prolex_product',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
    ]);
    foreach ($q->posts as $pid) {
        foreach (['_prolex_price', '_prolex_old_price'] as $key) {
            $raw = get_post_meta($pid, $key, true);
            if ($raw === '' || $raw === null) continue;
            $clean = (string) prolex_price_to_int($raw);
            if ($clean === '0') $clean = '';
            if ((string) $raw !== $clean) update_post_meta($pid, $key, $clean);
        }
    }
    update_option($flag, 'yes', false);
});

/**
 * Server-side search for /shop archive.
 * When ?pp_s=<query> is present, filter the main prolex_product archive query
 * across ALL paginated pages by matching title, content, excerpt, category
 * names, and the _prolex_features post meta. Without this, the client-side
 * filter only sees the 12 cards on the current page — Kadence (on page 2)
 * would never appear when searching "ka" from page 1, and vice-versa.
 */
if ( ! function_exists( 'prolex_shop_apply_search' ) ) {
    function prolex_shop_apply_search( $query ) {
        if ( is_admin() || ! $query->is_main_query() ) return;
        if ( ! $query->is_post_type_archive( 'prolex_product' ) ) return;
        $raw = isset( $_GET['pp_s'] ) ? sanitize_text_field( wp_unslash( $_GET['pp_s'] ) ) : '';
        $raw = trim( $raw );
        if ( $raw === '' ) return;

        // Match prolex_product IDs whose title / features / category contain the term.
        global $wpdb;
        $like  = '%' . $wpdb->esc_like( $raw ) . '%';
        $ids_title = $wpdb->get_col( $wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts}
             WHERE post_type = 'prolex_product' AND post_status = 'publish'
               AND ( post_title LIKE %s OR post_content LIKE %s OR post_excerpt LIKE %s )",
            $like, $like, $like
        ) );
        $ids_meta = $wpdb->get_col( $wpdb->prepare(
            "SELECT pm.post_id FROM {$wpdb->postmeta} pm
             INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE p.post_type = 'prolex_product' AND p.post_status = 'publish'
               AND pm.meta_key IN ( '_prolex_features', '_prolex_subtitle', '_prolex_badge' )
               AND pm.meta_value LIKE %s",
            $like
        ) );
        // Category-name match (e.g. searching "theme" matches all Theme cat products).
        $cat_term_ids = $wpdb->get_col( $wpdb->prepare(
            "SELECT t.term_id FROM {$wpdb->terms} t
             INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id
             WHERE tt.taxonomy = 'product_cat' AND ( t.name LIKE %s OR t.slug LIKE %s )",
            $like, $like
        ) );
        $ids_cat = array();
        if ( $cat_term_ids ) {
            $placeholders = implode( ',', array_fill( 0, count( $cat_term_ids ), '%d' ) );
            $ids_cat = $wpdb->get_col( $wpdb->prepare(
                "SELECT tr.object_id FROM {$wpdb->term_relationships} tr
                 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
                 INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
                 WHERE p.post_type = 'prolex_product' AND p.post_status = 'publish'
                   AND tt.taxonomy = 'product_cat' AND tt.term_id IN ( $placeholders )",
                ...array_map( 'intval', $cat_term_ids )
            ) );
        }

        $ids = array_values( array_unique( array_map( 'intval', array_merge(
            (array) $ids_title, (array) $ids_meta, (array) $ids_cat
        ) ) ) );

        if ( empty( $ids ) ) {
            // Force zero results so the empty-state shows on every page.
            $query->set( 'post__in', array( 0 ) );
            return;
        }
        $query->set( 'post__in', $ids );
        $query->set( 'orderby', 'post__in' );
    }
    add_action( 'pre_get_posts', 'prolex_shop_apply_search' );
}
