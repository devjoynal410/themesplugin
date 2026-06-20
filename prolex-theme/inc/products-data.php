<?php
// Shared product catalog (20 items, mirrored from rani4 reference)
if (!function_exists('prolex_products_catalog')) {
function prolex_products_catalog() {
    // v3.4.63 — if site already has WooCommerce products OR published prolex_product posts,
    // serve those instead of the hardcoded catalog. Site owner publishes → it appears.
    if ( function_exists( 'prolex_product_source' ) ) {
        $src = prolex_product_source();
        if ( 'woocommerce' === $src || 'prolex' === $src ) {
            $dyn = prolex_get_dynamic_products( array( 'limit' => 0 ) );
            if ( ! empty( $dyn ) ) return $dyn;
        }
    }
    $base = get_template_directory_uri() . '/assets/products/';
    return [
        ['name'=>'Astra Pro','cat'=>'Theme','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'','num'=>500,'img'=>$base.'astra-pro.jpg'],
        ['name'=>'OceanWP','cat'=>'Theme','price'=>'৳৫০০','old'=>'৳১,৫০০','badge'=>'','num'=>500,'img'=>$base.'oceanwp.jpg'],
        ['name'=>'Divi','cat'=>'Theme','price'=>'৳৪০০','old'=>'৳২,০০০','badge'=>'Popular','num'=>400,'img'=>$base.'divi.jpg'],
        ['name'=>'GeneratePress Premium','cat'=>'Theme','price'=>'৳২০০','old'=>'৳১,০০০','badge'=>'','num'=>200,'img'=>$base.'generatepress.jpg'],
        ['name'=>'Blocksy','cat'=>'Theme','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'New','num'=>500,'img'=>$base.'blocksy.jpg'],
        ['name'=>'Kadence Theme','cat'=>'Theme','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'','num'=>500,'img'=>$base.'kadence.jpg'],
        ['name'=>'Elementor Pro','cat'=>'Page Builder','price'=>'৳২০০','old'=>'৳২,৪০০','badge'=>'Bestseller','num'=>200,'img'=>$base.'elementor-pro.jpg'],
        ['name'=>'Crocoblock JetPlugins','cat'=>'Page Builder','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'','num'=>500,'img'=>$base.'crocoblock.jpg'],
        ['name'=>'GreenShift WP','cat'=>'Page Builder','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'New','num'=>500,'img'=>$base.'greenshift.jpg'],
        ['name'=>'Smart Slider Pro','cat'=>'Page Builder','price'=>'৳৮০০','old'=>'৳২,৪০০','badge'=>'','num'=>800,'img'=>$base.'smart-slider-pro.jpg'],
        ['name'=>'Rank Math Pro','cat'=>'SEO','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'Top Rated','num'=>500,'img'=>$base.'rank-math-pro.jpg'],
        ['name'=>'SEOPress','cat'=>'SEO','price'=>'৳৩০০','old'=>'৳১,৫০০','badge'=>'','num'=>300,'img'=>$base.'seo-press.jpg'],
        ['name'=>'SEOPress Pro','cat'=>'SEO','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'','num'=>500,'img'=>$base.'seo-press-pro.jpg'],
        ['name'=>'WP Rocket','cat'=>'Performance','price'=>'৳৩০০','old'=>'৳১,৫০০','badge'=>'Bestseller','num'=>300,'img'=>$base.'wp-rocket.jpg'],
        ['name'=>'WP Compressor Pro','cat'=>'Performance','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'','num'=>500,'img'=>$base.'wp-compressor-pro.jpg'],
        ['name'=>'OMGF Pro','cat'=>'Performance','price'=>'৳৪০০','old'=>'৳২,০০০','badge'=>'','num'=>400,'img'=>$base.'omgf-pro.jpg'],
        ['name'=>'Imagify Pro','cat'=>'Image Optimization','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'','num'=>500,'img'=>$base.'imagify-pro.jpg'],
        ['name'=>'ShortPixel Pro','cat'=>'Image Optimization','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'','num'=>500,'img'=>$base.'shortpixel-pro.jpg'],
        ['name'=>'PixelYourSite Pro','cat'=>'Marketing','price'=>'৳৮০০','old'=>'৳২,৪০০','badge'=>'','num'=>800,'img'=>$base.'pixel-your-site-pro.jpg'],
        ['name'=>'AffiliateWP','cat'=>'Marketing','price'=>'৳১,২০০','old'=>'৳৩,৬০০','badge'=>'','num'=>1200,'img'=>$base.'affiliatewp.jpg'],
        // v3.0.5 — 5 new products
        ['name'=>'WPForms Pro','cat'=>'Forms','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'New','num'=>500,'img'=>$base.'wpforms-pro.jpg'],
        ['name'=>'MonsterInsights Pro','cat'=>'Analytics','price'=>'৳৪০০','old'=>'৳২,০০০','badge'=>'','num'=>400,'img'=>$base.'monsterinsights-pro.jpg'],
        ['name'=>'UpdraftPlus Premium','cat'=>'Backup','price'=>'৳৬০০','old'=>'৳২,৫০০','badge'=>'','num'=>600,'img'=>$base.'updraftplus-premium.jpg'],
        ['name'=>'Wordfence Premium','cat'=>'Security','price'=>'৳৮০০','old'=>'৳৪,০০০','badge'=>'Top Rated','num'=>800,'img'=>$base.'wordfence-premium.jpg'],
        // v3.5.94 — PowerPack Elements for Elementor
        ['name'=>'PowerPack Elements for Elementor','cat'=>'Page Builder','price'=>'৳৫০০','old'=>'৳২,৫০০','badge'=>'New','num'=>500,'img'=>$base.'power-pack-elements.jpg'],
    ];
}
}

/* ----------------------------------------------------------------
 * Auto-seed 20 prolex_product posts on first admin visit.
 * Runs once (per version). User won't need to create products manually.
 * --------------------------------------------------------------- */
add_action('admin_init', 'prolex_autoseed_products');
function prolex_autoseed_products() {
    if (!current_user_can('manage_options')) return;
    if (get_option('prolex_products_seeded_v3') === 'yes') return;
    if (!post_type_exists('prolex_product')) return;

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $products = prolex_products_catalog();
    $wa_base  = get_theme_mod('prolex_whatsapp', 'https://wa.me/8801919052411');
    $theme_dir = get_template_directory();

    foreach ($products as $p) {
        // Skip if a product with the same title already exists
        $existing = get_page_by_title($p['name'], OBJECT, 'prolex_product');
        if ($existing) continue;

        $post_id = wp_insert_post([
            'post_type'   => 'prolex_product',
            'post_status' => 'publish',
            'post_title'  => $p['name'],
            'post_content'=> sprintf('%s — অরিজিনাল লাইসেন্স, লাইফটাইম আপডেট ও বাংলা সাপোর্টসহ।', $p['name']),
        ]);
        if (is_wp_error($post_id) || !$post_id) continue;

        update_post_meta($post_id, '_prolex_price',     $p['price']);
        update_post_meta($post_id, '_prolex_old_price', $p['old']);
        update_post_meta($post_id, '_prolex_badge',     $p['badge']);
        $wa_link = $wa_base . '?text=' . rawurlencode('আমি '.$p['name'].' কিনতে চাই।');
        update_post_meta($post_id, '_prolex_buy_url',   $wa_link);

        // Assign taxonomy term
        if (!empty($p['cat']) && taxonomy_exists('product_cat')) {
            wp_set_object_terms($post_id, [$p['cat']], 'product_cat', false);
        }

        // Sideload local theme image as featured image
        if (!empty($p['img'])) {
            $filename = basename(parse_url($p['img'], PHP_URL_PATH));
            $src_file = $theme_dir . '/assets/products/' . $filename;
            if (file_exists($src_file)) {
                $upload = wp_upload_bits($filename, null, file_get_contents($src_file));
                if (empty($upload['error'])) {
                    $wp_filetype = wp_check_filetype($filename, null);
                    $attach_id = wp_insert_attachment([
                        'post_mime_type' => $wp_filetype['type'],
                        'post_title'     => sanitize_file_name($p['name']),
                        'post_content'   => '',
                        'post_status'    => 'inherit',
                    ], $upload['file'], $post_id);
                    if ($attach_id) {
                        $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
                        wp_update_attachment_metadata($attach_id, $attach_data);
                        set_post_thumbnail($post_id, $attach_id);
                    }
                }
            }
        }
    }

    update_option('prolex_products_seeded_v3', 'yes');
    set_transient('prolex_seed_notice', count($products), 60);
}

add_action('admin_notices', function () {
    $n = get_transient('prolex_seed_notice');
    if (!$n) return;
    delete_transient('prolex_seed_notice');
    printf('<div class="notice notice-success is-dismissible"><p><strong>Themes Plugin Pixel Perfect:</strong> %dটি প্রোডাক্ট অটোমেটিক যোগ করা হয়েছে — Products মেনুতে দেখুন।</p></div>', (int)$n);
});

/* ----------------------------------------------------------------
 * v3.5.94 — Seed/refresh PowerPack Elements product once.
 * Runs after main seeder so existing sites also get this product
 * with the proper image, price (৳৫০০ per site — lifetime update)
 * and WhatsApp buy link. Idempotent: updates the existing post
 * if it is already there, otherwise creates it.
 * --------------------------------------------------------------- */
add_action('admin_init', 'prolex_seed_power_pack_elements');
function prolex_seed_power_pack_elements() {
    if (!current_user_can('manage_options')) return;
    if (get_option('prolex_ppe_seeded_v1') === 'yes') return;
    if (!post_type_exists('prolex_product')) return;

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $name        = 'PowerPack Elements for Elementor';
    $price       = '৳৫০০';
    $old_price   = '৳২,৫০০';
    $badge       = 'New';
    $img_file    = 'power-pack-elements.jpg';
    $description = 'PowerPack Elements for Elementor — ৩০+ প্রিমিয়াম Elementor widgets সহ অরিজিনাল লাইসেন্স। ৳৫০০ প্রতি সাইট, লাইফটাইম আপডেট ও বাংলা সাপোর্টসহ।';

    // Find existing post by slug first, then by title (slug is more reliable)
    $existing = get_page_by_path('power-pack-elements', OBJECT, 'prolex_product');
    if (!$existing) {
        $existing = get_page_by_title($name, OBJECT, 'prolex_product');
    }

    if ($existing && !empty($existing->ID)) {
        $post_id = (int) $existing->ID;
        wp_update_post(array(
            'ID'           => $post_id,
            'post_title'   => $name,
            'post_status'  => 'publish',
            'post_content' => $description,
        ));
    } else {
        $post_id = wp_insert_post(array(
            'post_type'    => 'prolex_product',
            'post_status'  => 'publish',
            'post_title'   => $name,
            'post_name'    => 'power-pack-elements',
            'post_content' => $description,
        ));
    }
    if (is_wp_error($post_id) || !$post_id) return;

    update_post_meta($post_id, '_prolex_price',     $price);
    update_post_meta($post_id, '_prolex_old_price', $old_price);
    update_post_meta($post_id, '_prolex_badge',     $badge);
    update_post_meta($post_id, '_prolex_license',   'প্রতি সাইট — লাইফটাইম আপডেট');

    $wa_base = get_theme_mod('prolex_whatsapp', 'https://wa.me/8801919052411');
    $wa_link = $wa_base . '?text=' . rawurlencode('আমি ' . $name . ' (৳৫০০/সাইট, লাইফটাইম আপডেট) কিনতে চাই।');
    update_post_meta($post_id, '_prolex_buy_url', $wa_link);

    if (taxonomy_exists('product_cat')) {
        wp_set_object_terms($post_id, array('Page Builder'), 'product_cat', false);
    }

    // Set featured image (only if missing) by sideloading bundled theme image
    if (!has_post_thumbnail($post_id)) {
        $src_file = get_template_directory() . '/assets/products/' . $img_file;
        if (file_exists($src_file)) {
            $upload = wp_upload_bits($img_file, null, file_get_contents($src_file));
            if (empty($upload['error'])) {
                $wp_filetype = wp_check_filetype($img_file, null);
                $attach_id = wp_insert_attachment(array(
                    'post_mime_type' => $wp_filetype['type'],
                    'post_title'     => sanitize_file_name($name),
                    'post_content'   => '',
                    'post_status'    => 'inherit',
                ), $upload['file'], $post_id);
                if ($attach_id) {
                    $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
                    wp_update_attachment_metadata($attach_id, $attach_data);
                    set_post_thumbnail($post_id, $attach_id);
                }
            }
        }
    }

    update_option('prolex_ppe_seeded_v1', 'yes');
}

/* ----------------------------------------------------------------
 * v3.8.8 — Seed scarcity stock for PixelYourSite Pro (100 sites, 0 sold).
 * Site owner can later override from WP Admin → Product Details.
 * Idempotent: runs once per version.
 * --------------------------------------------------------------- */
add_action('admin_init', 'prolex_seed_pys_stock_v1');
function prolex_seed_pys_stock_v1() {
    if (!current_user_can('manage_options')) return;
    if (get_option('prolex_pys_stock_seed_v1') === 'yes') return;
    if (!post_type_exists('prolex_product')) return;

    $candidates = ['pixelyoursite-pro','pixel-your-site-pro','pixelyoursite','pys-pro'];
    $post = null;
    foreach ($candidates as $slug) {
        $p = get_page_by_path($slug, OBJECT, 'prolex_product');
        if ($p) { $post = $p; break; }
    }
    if (!$post) {
        $post = get_page_by_title('PixelYourSite Pro', OBJECT, 'prolex_product');
    }
    if ($post && !empty($post->ID)) {
        $pid = (int) $post->ID;
        // Only set if not already configured by owner
        if ((string) get_post_meta($pid, '_prolex_stock_total', true) === '') {
            update_post_meta($pid, '_prolex_stock_total', '100');
        }
        if ((string) get_post_meta($pid, '_prolex_stock_sold', true) === '') {
            update_post_meta($pid, '_prolex_stock_sold', '0');
        }
        if ((string) get_post_meta($pid, '_prolex_stock_label', true) === '') {
            update_post_meta($pid, '_prolex_stock_label', 'লিমিটেড লাইফটাইম অফার — মাত্র ১০০ সাইটের স্টক!');
        }
    }
    update_option('prolex_pys_stock_seed_v1', 'yes');
}

/**
 * One-time migration: replace "City Bank" with generic "ব্যাংক" in
 * theme-mod settings (pay badges + bank info) saved by the site owner.
 * Runs once per WP install.
 */
add_action('admin_init', 'prolex_migrate_city_bank_v1');
function prolex_migrate_city_bank_v1() {
    if (!current_user_can('manage_options')) return;
    if (get_option('prolex_city_bank_migrated_v1') === 'yes') return;

    // 1. Payment badges
    $pay = (string) get_theme_mod('prolex_pay_badges', '');
    if ($pay !== '' && stripos($pay, 'City Bank') !== false) {
        $new = preg_replace('/City\s*Bank/i', 'ব্যাংক', $pay);
        set_theme_mod('prolex_pay_badges', $new);
    }

    // 2. Bank info line on checkout
    $bank = (string) get_theme_mod('prolex_bank_info', '');
    if ($bank !== '' && stripos($bank, 'City Bank') !== false) {
        // Remove ": City Bank " or "City Bank " patterns cleanly
        $new = preg_replace('/:\s*City\s*Bank\s*/i', ' ', $bank);
        $new = preg_replace('/City\s*Bank/i', 'ব্যাংক', $new);
        $new = preg_replace('/\s{2,}/', ' ', trim($new));
        set_theme_mod('prolex_bank_info', $new);
    }

    update_option('prolex_city_bank_migrated_v1', 'yes');
}
