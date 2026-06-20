<?php
/**
 * Themes Plugin Child — [epbd_thankyou] shortcode + /thank-you/ auto-render
 *
 * v1.4.50 — Dynamic order summary, status badge, 4-step progress,
 * email-confirmation notice, WhatsApp + Support buttons, noindex, etc.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* --------------------------------------------------------------
 * 0) Sitewide fix — strip stray spaces from `home`/`siteurl` options
 *    (db has "https://Themes Plugin.net" which breaks every link).
 *    Affects home_url(), site_url(), get_bloginfo('url') everywhere.
 * -------------------------------------------------------------- */
function epbd_ty_clean_url( $url ) {
    if ( ! is_string( $url ) ) { return $url; }
    // Remove ASCII spaces and lowercase the host portion only.
    $cleaned = str_replace( ' ', '', $url );
    $parts   = wp_parse_url( $cleaned );
    if ( ! empty( $parts['host'] ) ) {
        $cleaned = str_replace( $parts['host'], strtolower( $parts['host'] ), $cleaned );
    }
    return $cleaned;
}
add_filter( 'option_home',    'epbd_ty_clean_url', 1 );
add_filter( 'option_siteurl', 'epbd_ty_clean_url', 1 );
add_filter( 'home_url',       'epbd_ty_clean_url', 1 );
add_filter( 'site_url',       'epbd_ty_clean_url', 1 );
add_filter( 'network_home_url','epbd_ty_clean_url', 1 );
add_filter( 'network_site_url','epbd_ty_clean_url', 1 );

/* --------------------------------------------------------------
 * 1) Helper — fetch an order safely. Auth: logged-in owner OR
 *    matching email/phone in URL OR ?key= hmac token.
 * -------------------------------------------------------------- */
function epbd_ty_get_order() {
    $id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : ( isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0 );
    if ( ! $id ) { return null; }
    $p = get_post( $id );
    if ( ! $p || 'prolex_order' !== $p->post_type ) { return null; }

    $email = (string) get_post_meta( $id, '_po_email', true );
    $allow = false;

    if ( is_user_logged_in() ) {
        $u = wp_get_current_user();
        if ( $u && strtolower( $u->user_email ) === strtolower( $email ) ) { $allow = true; }
        if ( current_user_can( 'manage_options' ) ) { $allow = true; }
    }
    // HMAC token (issued on checkout redirect) — works for guest customers.
    $key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
    if ( ! $allow && $key ) {
        $expected = epbd_ty_token( $id );
        if ( hash_equals( $expected, $key ) ) { $allow = true; }
    }
    if ( ! $allow ) { return null; }
    return $p;
}
function epbd_ty_token( $order_id ) {
    return substr( hash_hmac( 'sha256', 'epbd_ty|' . (int) $order_id, wp_salt( 'auth' ) ), 0, 24 );
}

/* --------------------------------------------------------------
 * 2) Redirect checkout to /thank-you/?order=ID&key=TOKEN
 * -------------------------------------------------------------- */
add_filter( 'wp_redirect', 'epbd_ty_redirect_checkout', 99, 2 );
function epbd_ty_redirect_checkout( $location, $status ) {
    if ( strpos( $location, 'order=' ) === false ) { return $location; }
    // Only intercept our own checkout redirect (to /account/ or similar)
    $parts = wp_parse_url( $location );
    $qs    = array();
    if ( ! empty( $parts['query'] ) ) { parse_str( $parts['query'], $qs ); }
    $oid = isset( $qs['order'] ) ? absint( $qs['order'] ) : 0;
    if ( ! $oid ) { return $location; }
    $p = get_post( $oid );
    if ( ! $p || 'prolex_order' !== $p->post_type ) { return $location; }
    // Skip if user is heading to wp-admin
    if ( strpos( $location, '/wp-admin' ) !== false ) { return $location; }
    return home_url( '/thank-you/' ) . '?' . http_build_query( array(
        'order' => $oid,
        'key'   => epbd_ty_token( $oid ),
    ) );
}

/* --------------------------------------------------------------
 * 3) noindex + clean meta description on /thank-you/
 * -------------------------------------------------------------- */
add_action( 'wp_head', function () {
    if ( ! is_page() ) { return; }
    if ( get_post_field( 'post_name', get_queried_object_id() ) !== 'thank-you' ) { return; }
    echo "<meta name=\"robots\" content=\"noindex,nofollow\">\n";
}, 1 );

/* Cleaner meta description on /thank-you/ */
add_filter( 'pre_get_document_title', function ( $title ) {
    if ( is_page() && get_post_field( 'post_name', get_queried_object_id() ) === 'thank-you' ) {
        $brand = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
        return 'অর্ডার সফল — ' . $brand;
    }
    return $title;
}, 20 );

/* --------------------------------------------------------------
 * 4) Auto-replace /thank-you/ page content with our template,
 *    so admin does not have to edit the page. Also register the
 *    [epbd_thankyou] shortcode for use elsewhere.
 * -------------------------------------------------------------- */
add_shortcode( 'epbd_thankyou', 'epbd_ty_render' );

add_filter( 'the_content', function ( $content ) {
    if ( ! is_singular( 'page' ) ) { return $content; }
    if ( get_post_field( 'post_name', get_queried_object_id() ) !== 'thank-you' ) { return $content; }
    if ( ! in_the_loop() || ! is_main_query() ) { return $content; }
    // If admin already placed our shortcode, do nothing (shortcode handles render).
    if ( has_shortcode( $content, 'epbd_thankyou' ) ) { return $content; }
    return epbd_ty_render();
}, 20 );

/* --------------------------------------------------------------
 * 5) Render — the actual template
 * -------------------------------------------------------------- */
function epbd_ty_render( $atts = array(), $content = '', $tag = '' ) {
    $order      = epbd_ty_get_order();
    $brand_wa   = get_theme_mod( 'prolex_whatsapp', '+8801919052411' );
    $wa_digits  = preg_replace( '/\D+/', '', (string) $brand_wa );
    $support_em = get_option( 'admin_email' );
    if ( function_exists( 'prolex_child_get' ) ) {
        $support_em = (string) prolex_child_get( 'support_email', $support_em );
    }
    $shop_url    = epbd_ty_clean_url( home_url( '/shop/' ) );
    $contact_url = epbd_ty_clean_url( home_url( '/contact/' ) );
    $home_url    = epbd_ty_clean_url( home_url( '/' ) );

    // Status (defaults to "pending" when no order context).
    $status = $order ? (string) get_post_meta( $order->ID, '_po_status', true ) : 'pending';
    if ( $status === '' ) { $status = 'pending'; }

    // Build the 4 steps; status drives which is active/done.
    $steps = array(
        array( 'icon' => '📥', 'label' => 'অর্ডার রিসিভ',          'state' => 'done' ),
        array( 'icon' => '💳', 'label' => 'পেমেন্ট যাচাই',         'state' => 'active' ),
        array( 'icon' => '🔑', 'label' => 'লাইসেন্স অ্যাক্টিভেশন', 'state' => 'todo' ),
        array( 'icon' => '✉️', 'label' => 'ডেলিভারি কনফার্মেশন',   'state' => 'todo' ),
    );
    if ( in_array( $status, array( 'confirmed', 'paid', 'processing' ), true ) ) {
        $steps[1]['state'] = 'done'; $steps[2]['state'] = 'active';
    } elseif ( in_array( $status, array( 'activated', 'delivered' ), true ) ) {
        $steps[1]['state'] = 'done'; $steps[2]['state'] = 'done'; $steps[3]['state'] = 'active';
    } elseif ( in_array( $status, array( 'completed', 'complete' ), true ) ) {
        $steps[1]['state'] = $steps[2]['state'] = $steps[3]['state'] = 'done';
    } elseif ( in_array( $status, array( 'failed', 'cancelled', 'refunded' ), true ) ) {
        $steps[1]['state'] = 'failed';
    }

    // Status badge (label + color class).
    $badges = array(
        'pending'    => array( 'পেমেন্ট যাচাই চলছে',   'pending' ),
        'confirmed'  => array( 'পেমেন্ট কনফার্মড',      'success' ),
        'paid'       => array( 'পেমেন্ট কনফার্মড',      'success' ),
        'processing' => array( 'প্রসেসিং চলছে',          'info' ),
        'activated'  => array( 'অ্যাক্টিভেট সম্পন্ন',   'success' ),
        'delivered'  => array( 'ডেলিভার সম্পন্ন',        'success' ),
        'completed'  => array( 'সম্পূর্ণ',                'success' ),
        'complete'   => array( 'সম্পূর্ণ',                'success' ),
        'failed'     => array( 'ব্যর্থ',                  'danger' ),
        'cancelled'  => array( 'বাতিল',                  'danger' ),
        'refunded'   => array( 'রিফান্ডেড',              'danger' ),
    );
    $bdg = isset( $badges[ $status ] ) ? $badges[ $status ] : array( ucfirst( $status ), 'pending' );

    // Order fields.
    $oid    = $order ? (int) $order->ID : 0;
    $name   = $order ? (string) get_post_meta( $oid, '_po_name',   true ) : '';
    $email  = $order ? (string) get_post_meta( $oid, '_po_email',  true ) : '';
    $phone  = $order ? (string) get_post_meta( $oid, '_po_phone',  true ) : '';
    $method = $order ? (string) get_post_meta( $oid, '_po_method', true ) : '';
    $txn    = $order ? (string) get_post_meta( $oid, '_po_txn',    true ) : '';
    $total  = $order ? (float)  get_post_meta( $oid, '_po_total',  true ) : 0;
    $items  = $order ? (array)  get_post_meta( $oid, '_po_items',  true ) : array();
    if ( ! is_array( $items ) ) { $items = array(); }

    $bn = function ( $n ) {
        return str_replace(
            array( '0','1','2','3','4','5','6','7','8','9' ),
            array( '০','১','২','৩','৪','৫','৬','৭','৮','৯' ),
            (string) $n
        );
    };

    ob_start();
    ?>
    <div class="epbd-ty-wrap">
      <!-- Success header -->
      <header class="epbd-ty-hero" role="banner">
        <div class="epbd-ty-hero__check" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l4.5 4.5L19 7"/></svg>
        </div>
        <h1 class="epbd-ty-hero__title">অর্ডার সফল!</h1>
        <p class="epbd-ty-hero__sub">
          <?php if ( $oid ) : ?>
            অর্ডার নম্বর: <strong>#<?php echo esc_html( $bn( $oid ) ); ?></strong>
          <?php else : ?>
            ধন্যবাদ! আপনার অর্ডার আমাদের কাছে পৌঁছেছে।
          <?php endif; ?>
        </p>
        <span class="epbd-ty-badge epbd-ty-badge--<?php echo esc_attr( $bdg[1] ); ?>">
          <?php echo esc_html( $bdg[0] ); ?>
        </span>
      </header>

      <!-- 4-step progress -->
      <ol class="epbd-ty-steps" aria-label="অর্ডার প্রগ্রেস">
        <?php foreach ( $steps as $i => $s ) :
            $cls = 'is-' . esc_attr( $s['state'] ); ?>
          <li class="epbd-ty-steps__item <?php echo $cls; ?>">
            <span class="epbd-ty-steps__icon" aria-hidden="true">
              <?php if ( $s['state'] === 'done' ) echo '✅';
                    elseif ( $s['state'] === 'active' ) echo '🟡';
                    elseif ( $s['state'] === 'failed' ) echo '❌';
                    else echo '⬜'; ?>
            </span>
            <span class="epbd-ty-steps__label"><?php echo esc_html( $s['label'] ); ?></span>
          </li>
        <?php endforeach; ?>
      </ol>

      <!-- Email confirmation notice -->
      <div class="epbd-ty-note" role="note">
        <span class="epbd-ty-note__icon" aria-hidden="true">✉️</span>
        <div>
          <strong>আপনার ইমেইলে কনফার্মেশন পাঠানো হয়েছে</strong>
          <?php if ( $email ) : ?>
            <span class="epbd-ty-note__addr"> — <?php echo esc_html( $email ); ?></span>
          <?php endif; ?>
          <p>না পেলে অনুগ্রহ করে <strong>Spam / Promotions</strong> ফোল্ডার চেক করুন।</p>
        </div>
      </div>

      <?php if ( $oid ) : ?>
      <!-- Order summary card -->
      <section class="epbd-ty-card" aria-labelledby="epbd-ty-sum">
        <h2 id="epbd-ty-sum" class="epbd-ty-card__title">অর্ডার সারাংশ</h2>
        <?php if ( ! empty( $items ) ) : ?>
        <ul class="epbd-ty-items">
          <?php foreach ( $items as $it ) :
            $iname = isset( $it['name'] )  ? (string) $it['name']  : '';
            $iqty  = isset( $it['qty'] )   ? (int)    $it['qty']   : 1;
            $ip    = isset( $it['price'] ) ? (float)  $it['price'] : 0;
            if ( $iname === '' ) continue; ?>
            <li>
              <span class="epbd-ty-items__name"><?php echo esc_html( $iname ); ?></span>
              <span class="epbd-ty-items__qty"><?php echo esc_html( $bn( $iqty ) ); ?> × ৳<?php echo esc_html( $bn( number_format( $ip, 0, '.', '' ) ) ); ?></span>
              <span class="epbd-ty-items__line">৳<?php echo esc_html( $bn( number_format( $ip * $iqty, 0, '.', '' ) ) ); ?></span>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <dl class="epbd-ty-meta">
          <?php if ( $name )   : ?><div><dt>নাম</dt><dd><?php echo esc_html( $name );  ?></dd></div><?php endif; ?>
          <?php if ( $email )  : ?><div><dt>ইমেইল</dt><dd><?php echo esc_html( $email ); ?></dd></div><?php endif; ?>
          <?php if ( $phone )  : ?><div><dt>ফোন</dt><dd><?php echo esc_html( $phone ); ?></dd></div><?php endif; ?>
          <?php if ( $method ) : ?><div><dt>পেমেন্ট মেথড</dt><dd><?php echo esc_html( ucfirst( $method ) ); ?></dd></div><?php endif; ?>
          <?php if ( $txn )    : ?><div><dt>ট্রানজেকশন আইডি</dt><dd><code><?php echo esc_html( $txn ); ?></code></dd></div><?php endif; ?>
          <?php if ( $total )  : ?><div class="epbd-ty-meta__total"><dt>সর্বমোট</dt><dd>৳<?php echo esc_html( $bn( number_format( $total, 0, '.', '' ) ) ); ?></dd></div><?php endif; ?>
        </dl>
      </section>
      <?php endif; ?>

      <!-- Support actions -->
      <div class="epbd-ty-actions" role="group" aria-label="যোগাযোগ">
        <?php if ( $wa_digits ) : ?>
          <a class="epbd-ty-btn epbd-ty-btn--wa" target="_blank" rel="noopener"
             href="<?php echo esc_url( 'https://wa.me/' . $wa_digits . ( $oid ? '?text=' . rawurlencode( 'অর্ডার #' . $oid . ' সম্পর্কে সাহায্য চাই।' ) : '' ) ); ?>">
            <span aria-hidden="true">📱</span> WhatsApp এ যোগাযোগ
          </a>
        <?php endif; ?>
        <a class="epbd-ty-btn epbd-ty-btn--ticket"
           href="<?php echo esc_url( $contact_url ); ?>">
          <span aria-hidden="true">🎫</span> সাপোর্ট টিকেট খুলুন
        </a>
      </div>

      <!-- Navigation -->
      <div class="epbd-ty-nav">
        <a class="epbd-ty-btn epbd-ty-btn--ghost" href="<?php echo esc_url( $shop_url ); ?>">🛍️ আরও শপিং করুন</a>
        <a class="epbd-ty-btn epbd-ty-btn--link" href="<?php echo esc_url( $home_url ); ?>">← হোমপেইজে ফিরুন</a>
      </div>
    </div>

    <style>
      .epbd-ty-wrap{max-width:760px;margin:24px auto;padding:0 16px;font-family:inherit;color:#0f172a}
      .epbd-ty-hero{
        text-align:center;padding:32px 22px;border-radius:18px;
        background:linear-gradient(180deg,#ecfdf5 0%,#d1fae5 100%);
        border:1px solid #6ee7b7;box-shadow:0 10px 30px -12px rgba(16,185,129,.35);
        margin-bottom:18px;
      }
      .epbd-ty-hero__check{
        width:72px;height:72px;border-radius:50%;
        background:#10b981;color:#fff;display:grid;place-items:center;
        margin:0 auto 12px;box-shadow:0 8px 24px -6px rgba(16,185,129,.55);
      }
      .epbd-ty-hero__title{margin:0 0 6px;font-size:26px;font-weight:800;color:#065f46;line-height:1.2}
      .epbd-ty-hero__sub{margin:0 0 12px;font-size:14.5px;color:#047857}
      .epbd-ty-badge{
        display:inline-block;padding:6px 14px;border-radius:999px;
        font-size:12.5px;font-weight:700;letter-spacing:.2px;
      }
      .epbd-ty-badge--pending{background:#fef3c7;color:#92400e;border:1px solid #fcd34d}
      .epbd-ty-badge--success{background:#dcfce7;color:#166534;border:1px solid #86efac}
      .epbd-ty-badge--info   {background:#dbeafe;color:#1e40af;border:1px solid #93c5fd}
      .epbd-ty-badge--danger {background:#fee2e2;color:#991b1b;border:1px solid #fca5a5}

      .epbd-ty-steps{
        display:grid;grid-template-columns:repeat(4,1fr);gap:8px;
        list-style:none;padding:14px;margin:0 0 18px;
        background:#fff;border:1px solid #e2e8f0;border-radius:14px;
      }
      .epbd-ty-steps__item{
        text-align:center;padding:10px 6px;border-radius:10px;
        background:#f8fafc;border:1px solid transparent;font-size:12.5px;line-height:1.35;
      }
      .epbd-ty-steps__item.is-done  {background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
      .epbd-ty-steps__item.is-active{background:#fef3c7;border-color:#fcd34d;color:#92400e;animation:epbd-ty-pulse 1.8s ease-in-out infinite}
      .epbd-ty-steps__item.is-failed{background:#fee2e2;border-color:#fca5a5;color:#991b1b}
      .epbd-ty-steps__icon{display:block;font-size:20px;margin-bottom:4px}
      .epbd-ty-steps__label{font-weight:600}
      @keyframes epbd-ty-pulse{0%,100%{box-shadow:0 0 0 0 rgba(217,119,6,.0)}50%{box-shadow:0 0 0 6px rgba(217,119,6,.15)}}
      @media(max-width:560px){.epbd-ty-steps{grid-template-columns:repeat(2,1fr)}}

      .epbd-ty-note{
        display:flex;gap:12px;align-items:flex-start;
        padding:14px 16px;border-radius:12px;margin:0 0 18px;
        background:#eff6ff;border:1px solid #bfdbfe;color:#1e3a8a;font-size:13.5px;line-height:1.55;
      }
      .epbd-ty-note__icon{font-size:22px;line-height:1}
      .epbd-ty-note__addr{color:#1e40af;font-weight:600}
      .epbd-ty-note p{margin:6px 0 0;color:#1e40af}

      .epbd-ty-card{
        background:#fff;border:1px solid #e2e8f0;border-radius:14px;
        padding:18px 20px;margin:0 0 18px;
      }
      .epbd-ty-card__title{margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a}
      .epbd-ty-items{list-style:none;padding:0;margin:0 0 14px;border-top:1px solid #f1f5f9}
      .epbd-ty-items li{
        display:grid;grid-template-columns:1fr auto auto;gap:8px;align-items:center;
        padding:10px 0;border-bottom:1px solid #f1f5f9;font-size:13.5px;
      }
      .epbd-ty-items__qty{color:#64748b;font-size:12.5px}
      .epbd-ty-items__line{font-weight:700;color:#0f172a;min-width:60px;text-align:right}
      .epbd-ty-meta{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:0}
      .epbd-ty-meta>div{padding:10px 12px;background:#f8fafc;border-radius:10px}
      .epbd-ty-meta dt{font-size:11.5px;color:#64748b;margin:0 0 2px;text-transform:uppercase;letter-spacing:.4px}
      .epbd-ty-meta dd{margin:0;font-weight:600;color:#0f172a;font-size:13.5px;word-break:break-word}
      .epbd-ty-meta__total{grid-column:1/-1;background:#0f172a !important;color:#fff}
      .epbd-ty-meta__total dt{color:#cbd5e1}
      .epbd-ty-meta__total dd{color:#fff;font-size:18px}
      @media(max-width:480px){.epbd-ty-meta{grid-template-columns:1fr}}

      .epbd-ty-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:0 0 12px}
      @media(max-width:480px){.epbd-ty-actions{grid-template-columns:1fr}}
      .epbd-ty-btn{
        display:inline-flex;align-items:center;justify-content:center;gap:8px;
        padding:12px 18px;border-radius:10px;font-weight:700;font-size:14px;
        text-decoration:none;transition:transform .15s,filter .15s,box-shadow .15s;
      }
      .epbd-ty-btn:hover{transform:translateY(-1px);filter:brightness(1.05)}
      .epbd-ty-btn--wa{background:#25d366;color:#fff;box-shadow:0 6px 18px -6px rgba(37,211,102,.55)}
      .epbd-ty-btn--ticket{background:#4338ca;color:#fff;box-shadow:0 6px 18px -6px rgba(67,56,202,.55)}
      .epbd-ty-btn--ghost{background:#fff;color:#0f172a;border:1px solid #cbd5e1}
      .epbd-ty-btn--link{background:transparent;color:#475569}
      .epbd-ty-nav{display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:10px}
    </style>
    <?php
    $html = ob_get_clean();
    // Belt-and-suspenders: strip stray spaces from any href/src inside the
    // shortcode output, in case an upstream filter didn't run on the DB
    // option (e.g. `https://Themes Plugin.net/...`).
    $html = preg_replace_callback(
        '#\b(href|src)="([^"]*)"#i',
        function ( $m ) {
            $url = str_replace( ' ', '', $m[2] );
            $parts = wp_parse_url( $url );
            if ( ! empty( $parts['host'] ) ) {
                $url = str_replace( $parts['host'], strtolower( $parts['host'] ), $url );
            }
            return $m[1] . '="' . esc_attr( $url ) . '"';
        },
        $html
    );
    return $html;
}
