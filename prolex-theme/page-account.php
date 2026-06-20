<?php
/**
 * Template Name: Account
 * Themes Plugin Pixel Perfect — Login / Register / Customer Dashboard
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$is_in    = is_user_logged_in();
$err      = isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : '';
$notice   = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
$prefill_email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : '';
$unverified    = isset( $_GET['unverified'] ) ? sanitize_email( wp_unslash( $_GET['unverified'] ) ) : '';
$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
$tab      = isset( $_GET['tab'] ) && $_GET['tab'] === 'register' ? 'register' : 'login';
$account_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : prolex_account_url();

$__pid          = get_queried_object_id();
$__page_title   = $__pid ? get_the_title( $__pid ) : '';
$__page_excerpt = $__pid ? trim( wp_strip_all_tags( get_the_excerpt( $__pid ) ) ) : '';
// Meta-driven labels (set under Page → Custom Fields, optional).
$__in_eyebrow   = $__pid ? trim( (string) get_post_meta( $__pid, '_prolex_eyebrow_in',  true ) ) : '';
$__in_title     = $__pid ? trim( (string) get_post_meta( $__pid, '_prolex_title_in',    true ) ) : '';
$__in_sub       = $__pid ? trim( (string) get_post_meta( $__pid, '_prolex_subtitle_in', true ) ) : '';
$__out_eyebrow  = $__pid ? trim( (string) get_post_meta( $__pid, '_prolex_eyebrow',     true ) ) : '';
$__out_sub      = $__pid ? trim( (string) get_post_meta( $__pid, '_prolex_subtitle',    true ) ) : '';
if ( $__in_eyebrow === '' ) { $__in_eyebrow = 'আমার অ্যাকাউন্ট'; }
// Logged-in title template — %s = user display name/email.
if ( $__in_title === '' )   { $__in_title   = 'স্বাগতম, %s'; }
if ( $__in_sub === '' )     { $__in_sub     = 'আপনার অর্ডার ট্র্যাক করুন এবং প্রোফাইল ম্যানেজ করুন।'; }
if ( $__out_eyebrow === '' ){ $__out_eyebrow = 'অ্যাকাউন্ট'; }
if ( $__out_sub === '' )    { $__out_sub     = ( $__page_excerpt !== '' ? $__page_excerpt : 'দ্রুত চেকআউট, অর্ডার হিস্টরি ও বিশেষ অফারের জন্য অ্যাকাউন্ট তৈরি করুন।' ); }
$__out_title = $__page_title !== '' ? $__page_title : 'লগইন বা রেজিস্ট্রেশন';
?>
<main id="primary" class="pp-account">
    <div class="ph-container ph-container--narrow">

    <?php if ( $is_in ) :
        $user   = wp_get_current_user();
        $orders = function_exists( 'prolex_get_user_orders' ) ? prolex_get_user_orders( $user->ID ) : array();
        $__display_name = $user->display_name ?: $user->user_email;
    ?>

        <header class="pp-account__head">
            <p class="ph-head__eyebrow"><?php echo esc_html( $__in_eyebrow ); ?></p>
            <h1><?php echo esc_html( sprintf( $__in_title, $__display_name ) ); ?></h1>
            <p class="pp-account__sub"><?php echo esc_html( $__in_sub ); ?></p>
        </header>

        <?php if ( $order_id ) : ?>
            <div class="pp-alert pp-alert--success">
                ✓ আপনার অর্ডার <strong>#<?php echo (int) $order_id; ?></strong> সফলভাবে গ্রহণ করা হয়েছে। নিশ্চিতকরণ ইমেইল পাঠানো হয়েছে।
            </div>
        <?php endif; ?>

        <?php
        $__pmsg = isset( $_GET['pmsg'] ) ? sanitize_key( wp_unslash( $_GET['pmsg'] ) ) : '';
        $__pmsg_map = array(
            'saved'       => array( 'success', '✓ প্রোফাইল সফলভাবে আপডেট হয়েছে।' ),
            'name_bad'    => array( 'error',   '⚠ নাম কমপক্ষে ২ অক্ষর হতে হবে।' ),
            'pw_changed'  => array( 'success', '✓ পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে।' ),
            'pw_wrong'    => array( 'error',   '⚠ বর্তমান পাসওয়ার্ড ভুল।' ),
            'pw_short'    => array( 'error',   '⚠ নতুন পাসওয়ার্ড কমপক্ষে ৮ অক্ষর হতে হবে।' ),
            'pw_mismatch' => array( 'error',   '⚠ নতুন পাসওয়ার্ড দুইবার মেলেনি।' ),
        );
        if ( $__pmsg && isset( $__pmsg_map[ $__pmsg ] ) ) :
            list( $__cls, $__txt ) = $__pmsg_map[ $__pmsg ]; ?>
            <div class="pp-alert pp-alert--<?php echo esc_attr( $__cls ); ?>"><?php echo esc_html( $__txt ); ?></div>
        <?php endif; ?>

        <div class="pp-account__grid">
            <aside class="pp-account__side">
                <ul>
                    <li class="<?php echo $account_tab === 'support' ? '' : 'is-active'; ?>"><a href="<?php echo esc_url( prolex_account_url() ); ?>#orders">📦 আমার অর্ডার</a></li>
                    <li><a href="<?php echo esc_url( prolex_account_url() ); ?>#store-credit">💳 Store Credit</a></li>
                    <li><a href="<?php echo esc_url( prolex_account_url() ); ?>#profile">👤 প্রোফাইল</a></li>
                    <li class="<?php echo $account_tab === 'support' ? 'is-active' : ''; ?>"><a href="<?php echo esc_url( add_query_arg( 'tab', 'support', prolex_account_url() ) ); ?>">🛟 সাপোর্ট টিকেট</a></li>
                    <li>
                        <form method="post" action="<?php echo esc_url( prolex_account_url() ); ?>" style="display:inline">
                            <?php wp_nonce_field( 'prolex_logout' ); ?>
                            <input type="hidden" name="prolex_action" value="logout">
                            <button type="submit" class="pp-linkbtn">🚪 লগআউট</button>
                        </form>
                    </li>
                </ul>
            </aside>

            <section class="pp-account__main">
                <?php if ( $account_tab === 'support' && function_exists( 'prolex_render_support_tab' ) ) :
                    prolex_render_support_tab();
                else :
                ?>
                <?php
                // ----- Dashboard summary: totals, status breakdown, latest order -----
                $sum_total      = 0.0;
                $sum_count      = is_array( $orders ) ? count( $orders ) : 0;
                $sum_status     = array( 'pending' => 0, 'paid' => 0, 'completed' => 0, 'cancelled' => 0 );
                $sum_latest     = null;
                $sum_latest_ts  = 0;
                if ( ! empty( $orders ) ) {
                    foreach ( $orders as $__o ) {
                        $sum_total += (float) get_post_meta( $__o->ID, '_po_total', true );
                        $__st = (string) get_post_meta( $__o->ID, '_po_status', true ) ?: 'pending';
                        if ( ! isset( $sum_status[ $__st ] ) ) { $sum_status[ $__st ] = 0; }
                        $sum_status[ $__st ]++;
                        $__ts = strtotime( $__o->post_date );
                        if ( $__ts > $sum_latest_ts ) { $sum_latest_ts = $__ts; $sum_latest = $__o; }
                    }
                }
                $sum_completed = (int) $sum_status['paid'] + (int) $sum_status['completed'];
                $sum_currency  = function_exists( 'prolex_currency_symbol' ) ? prolex_currency_symbol() : '৳';
                ?>
                <div class="pp-stats" role="region" aria-label="অর্ডার সারাংশ">
                    <div class="pp-stat pp-stat--total">
                        <span class="pp-stat__icon" aria-hidden="true">💰</span>
                        <span class="pp-stat__label">মোট খরচ</span>
                        <span class="pp-stat__value"><?php echo esc_html( $sum_currency ); ?><?php echo esc_html( number_format_i18n( $sum_total, 2 ) ); ?></span>
                        <span class="pp-stat__sub"><?php echo esc_html( number_format_i18n( $sum_count ) ); ?> টি অর্ডার</span>
                    </div>
                    <div class="pp-stat pp-stat--ok">
                        <span class="pp-stat__icon" aria-hidden="true">✅</span>
                        <span class="pp-stat__label">সম্পন্ন</span>
                        <span class="pp-stat__value"><?php echo esc_html( number_format_i18n( $sum_completed ) ); ?></span>
                        <span class="pp-stat__sub">paid / completed</span>
                    </div>
                    <div class="pp-stat pp-stat--pending">
                        <span class="pp-stat__icon" aria-hidden="true">⏳</span>
                        <span class="pp-stat__label">পেন্ডিং</span>
                        <span class="pp-stat__value"><?php echo esc_html( number_format_i18n( (int) $sum_status['pending'] ) ); ?></span>
                        <span class="pp-stat__sub">প্রক্রিয়াধীন</span>
                    </div>
                    <div class="pp-stat pp-stat--cancel">
                        <span class="pp-stat__icon" aria-hidden="true">🚫</span>
                        <span class="pp-stat__label">বাতিল</span>
                        <span class="pp-stat__value"><?php echo esc_html( number_format_i18n( (int) $sum_status['cancelled'] ) ); ?></span>
                        <span class="pp-stat__sub">cancelled</span>
                    </div>
                </div>

                <?php if ( $sum_latest ) :
                    $__lid    = $sum_latest->ID;
                    $__lno    = (string) get_post_meta( $__lid, '_order_no', true );
                    if ( $__lno === '' ) { $__lno = (string) get_post_meta( $__lid, 'order_no', true ); }
                    if ( $__lno === '' ) { $__lno = (string) $__lid; }
                    $__lst    = (string) get_post_meta( $__lid, '_po_status', true ) ?: 'pending';
                    $__ltotal = (float) get_post_meta( $__lid, '_po_total', true );
                    $__litems = (array) get_post_meta( $__lid, '_po_items', true );
                ?>
                <div class="pp-latest">
                    <div class="pp-latest__head">
                        <span class="pp-latest__eyebrow">সর্বশেষ অর্ডার</span>
                        <span class="pp-order__status pp-order__status--<?php echo esc_attr( $__lst ); ?>"><?php echo esc_html( ucfirst( $__lst ) ); ?></span>
                    </div>
                    <div class="pp-latest__body">
                        <div class="pp-latest__no">অর্ডার <strong>#<?php echo esc_html( $__lno ); ?></strong></div>
                        <div class="pp-latest__meta">
                            📅 <?php echo esc_html( get_the_date( '', $sum_latest ) ); ?>
                            &nbsp;•&nbsp;
                            🛒 <?php echo esc_html( number_format_i18n( count( $__litems ) ) ); ?> টি আইটেম
                            &nbsp;•&nbsp;
                            💵 <?php echo esc_html( $sum_currency ); ?><?php echo esc_html( number_format_i18n( $__ltotal, 2 ) ); ?>
                        </div>
                    </div>
                    <a class="pp-latest__cta" href="#orders">বিস্তারিত দেখুন →</a>
                </div>
                <?php endif; ?>

                <h2 id="orders" style="margin-top:24px">আপনার অর্ডারসমূহ</h2>
                <?php if ( empty( $orders ) ) : ?>
                    <div class="pp-empty">
                        <p>এখনো কোনো অর্ডার নেই।</p>
                        <a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>" class="ph-btn ph-btn--primary">প্রোডাক্ট দেখুন</a>
                    </div>
                <?php else : ?>
                    <div class="pp-order-list">
                        <?php foreach ( $orders as $o ) :
                            $items  = (array) get_post_meta( $o->ID, '_po_items',  true );
                            $total  = (float) get_post_meta( $o->ID, '_po_total',  true );
                            $status = (string) get_post_meta( $o->ID, '_po_status', true ) ?: 'pending';
                            $method = (string) get_post_meta( $o->ID, '_po_method', true );
                            // Discount + savings breakdown (so customers can verify the applied discount).
                            $tier_pct    = (int)    get_post_meta( $o->ID, '_po_tier_pct',    true );
                            $tier_amount = (float)  get_post_meta( $o->ID, '_po_tier_amount', true );
                            $tier_label  = (string) get_post_meta( $o->ID, '_po_tier_label',  true );
                            $cpn_code    = (string) get_post_meta( $o->ID, '_po_coupon_code',   true );
                            $cpn_amount  = (float)  get_post_meta( $o->ID, '_po_coupon_amount', true );
                            $credit_used = (float)  get_post_meta( $o->ID, '_po_credit_used',   true );
                            $items_sub   = 0;
                            foreach ( (array) $items as $it ) {
                                $items_sub += (float) ( $it['price'] ?? 0 ) * max( 1, (int) ( $it['qty'] ?? 1 ) );
                            }
                            $total_savings = $tier_amount + $cpn_amount;
                            // Display order number (admin-assigned) with fallback to ID
                            $order_no = (string) get_post_meta( $o->ID, '_order_no', true );
                            if ( $order_no === '' ) $order_no = (string) get_post_meta( $o->ID, 'order_no', true );
                            if ( $order_no === '' ) $order_no = (string) $o->ID;
                            // License expiry (set by fulfillment for yearly products)
                            $exp_raw = (string) get_post_meta( $o->ID, '_license_expires_at', true );
                            $exp_ts  = $exp_raw ? strtotime( $exp_raw ) : 0;
                            $exp_label = ''; $exp_class = '';
                            $renew_eligible = false;
                            $renew_threshold = function_exists( 'prolex_child_get' )
                                ? (int) prolex_child_get( 'renew_threshold_days', 7 )
                                : 7;
                            if ( $exp_ts ) {
                                $diff = $exp_ts - current_time( 'timestamp' );
                                if ( $diff <= 0 ) {
                                    $exp_class = 'expired';
                                    $exp_label = '⛔ মেয়াদ শেষ হয়েছে';
                                    $renew_eligible = true;
                                } else {
                                    $d = (int) floor( $diff / DAY_IN_SECONDS );
                                    $h = (int) floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
                                    $m = (int) floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
                                    $parts = array();
                                    if ( $d > 0 ) { $parts[] = number_format_i18n( $d ) . ' দিন'; }
                                    if ( $h > 0 ) { $parts[] = number_format_i18n( $h ) . ' ঘন্টা'; }
                                    // Show minutes when within last day, or as a fallback when nothing else qualifies.
                                    if ( $m > 0 && ( $d === 0 || count( $parts ) < 2 ) ) {
                                        $parts[] = number_format_i18n( $m ) . ' মিনিট';
                                    }
                                    if ( empty( $parts ) ) { $parts[] = '১ মিনিটের কম'; }
                                    $human = implode( ' ', $parts );
                                    if ( $d > 30 ) {
                                        $exp_class = 'ok';
                                        $exp_label = '⏳ মেয়াদ বাকি ' . $human;
                                    } elseif ( $d >= 7 ) {
                                        $exp_class = 'ok';
                                        $exp_label = '⏳ মেয়াদ বাকি ' . $human;
                                    } else {
                                        $exp_class = 'warn';
                                        $exp_label = '⚠️ মেয়াদ বাকি মাত্র ' . $human;
                                    }
                                    if ( $d <= $renew_threshold ) {
                                        $renew_eligible = true;
                                    }
                                }
                            }
                            // Resolve renew URL (per-order → per-product → global template).
                            $renew_url = '';
                            $renew_error = '';
                            if ( $renew_eligible ) {
                                if ( function_exists( 'prolex_resolve_renew_url' ) ) {
                                    $r           = prolex_resolve_renew_url( $o->ID );
                                    $renew_url   = isset( $r['url'] )   ? (string) $r['url']   : '';
                                    $renew_error = isset( $r['error'] ) ? (string) $r['error'] : '';
                                } elseif ( function_exists( 'prolex_get_renew_url' ) ) {
                                    $renew_url = prolex_get_renew_url( $o->ID );
                                }
                            }
                            $renew_label = function_exists( 'prolex_child_get' )
                                ? (string) prolex_child_get( 'renew_button_label', '🔁 এখনই রিনিউ করুন' )
                                : '🔁 এখনই রিনিউ করুন';
                            // Site(s) where the order's products are to be used.
                            $order_site = '';
                            $w = get_post_meta( $o->ID, '_po_website_url', true );
                            if ( is_string( $w ) && $w !== '' ) {
                                $order_site = $w;
                            } else {
                                $s = get_post_meta( $o->ID, '_po_site', true );
                                if ( is_array( $s ) && ! empty( $s['url'] ) ) {
                                    $order_site = (string) $s['url'];
                                }
                            }
                        ?>
                            <article class="pp-order">
                                <header class="pp-order__head">
                                    <div class="pp-order__meta">
                                        <span class="pp-order__no">অর্ডার <strong>#<?php echo esc_html( $order_no ); ?></strong></span>
                                        <small class="pp-order__date">📅 <?php echo esc_html( get_the_date( '', $o ) ); ?></small>
                                    </div>
                                    <span class="pp-order__status pp-order__status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( ucfirst( $status ) ); ?></span>
                                </header>
                                <?php if ( $exp_label ) : ?>
                                    <p class="pp-order__expiry pp-order__expiry--<?php echo esc_attr( $exp_class ); ?>">
                                        <?php echo esc_html( $exp_label ); ?>
                                        <small>(শেষ: <?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' g:i a', $exp_ts ) ); ?>)</small>
                                    </p>
                                <?php endif; ?>
                                <?php if ( $renew_eligible && $renew_url ) : ?>
                                    <a class="pp-order__renew pp-order__renew--<?php echo esc_attr( $exp_class ?: 'warn' ); ?>"
                                       href="<?php echo esc_url( $renew_url ); ?>"
                                       data-order-no="<?php echo esc_attr( $order_no ); ?>"
                                       aria-label="<?php echo esc_attr( sprintf( 'অর্ডার #%s রিনিউ করুন', $order_no ) ); ?>">
                                        <?php echo esc_html( $renew_label ); ?>
                                    </a>
                                <?php elseif ( $renew_eligible && $renew_error ) : ?>
                                    <p class="pp-order__renew-error" role="alert">
                                        <span class="pp-order__renew-error__icon" aria-hidden="true">⚠️</span>
                                        <span class="pp-order__renew-error__text"><?php echo esc_html( $renew_error ); ?></span>
                                    </p>
                                <?php endif; ?>
                                <?php if ( $order_site ) : ?>
                                    <p class="pp-order__site">
                                        🌐 <strong>ব্যবহারের সাইট:</strong>
                                        <a href="<?php echo esc_url( $order_site ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $order_site ); ?></a>
                                    </p>
                                <?php endif; ?>
                                <ul class="pp-order__items">
                                    <?php foreach ( $items as $it ) :
                                        $item_site = is_array( $it ) && ! empty( $it['url'] ) ? (string) $it['url'] : '';
                                        $row_site  = $item_site !== '' ? $item_site : $order_site;
                                    ?>
                                        <li>
                                            <?php echo esc_html( $it['name'] ); ?> × <?php echo (int) $it['qty']; ?>
                                            <small>(৳<?php echo esc_html( number_format( (float) $it['price'], 0 ) ); ?>)</small>
                                            <?php if ( $row_site ) : ?>
                                                <br>
                                                <small class="pp-order__item-site">
                                                    🌐 <a href="<?php echo esc_url( $row_site ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $row_site ); ?></a>
                                                </small>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="pp-order__breakdown" aria-label="মূল্য বিভাজন">
                                    <div class="pp-order__brow"><span>সাবটোটাল</span><strong>৳<?php echo esc_html( number_format( $items_sub, 0 ) ); ?></strong></div>
                                    <?php if ( $tier_amount > 0 ) : ?>
                                        <div class="pp-order__brow pp-order__brow--save">
                                            <span>🎉 টিয়ার ডিসকাউন্ট (<?php echo esc_html( prolex_bn_number( $tier_pct ) ); ?>%<?php echo $tier_label ? ' · ' . esc_html( $tier_label ) : ''; ?>)</span>
                                            <strong>−৳<?php echo esc_html( number_format( $tier_amount, 0 ) ); ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $cpn_amount > 0 ) : ?>
                                        <div class="pp-order__brow pp-order__brow--save">
                                            <span>কুপন<?php echo $cpn_code ? ' (' . esc_html( $cpn_code ) . ')' : ''; ?></span>
                                            <strong>−৳<?php echo esc_html( number_format( $cpn_amount, 0 ) ); ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $credit_used > 0 ) : ?>
                                        <div class="pp-order__brow pp-order__brow--save">
                                            <span>💳 Store Credit ব্যবহার</span>
                                            <strong>−৳<?php echo esc_html( number_format( $credit_used, 0 ) ); ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ( $total_savings > 0 ) : ?>
                                        <div class="pp-order__brow pp-order__brow--savings">
                                            <span>💰 আপনি সাশ্রয় করেছেন</span>
                                            <strong>৳<?php echo esc_html( number_format( $total_savings, 0 ) ); ?></strong>
                                        </div>
                                    <?php endif; ?>
                                    <div class="pp-order__brow pp-order__brow--total">
                                        <span>মোট পরিশোধিত</span>
                                        <strong>৳<?php echo esc_html( number_format( $total, 0 ) ); ?></strong>
                                    </div>
                                </div>
                                <footer class="pp-order__foot">
                                    <span>পেমেন্ট: <?php echo esc_html( strtoupper( $method ) ); ?></span>
                                </footer>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h2 id="store-credit" style="margin-top:32px">💳 Store Credit</h2>
                <?php echo do_shortcode( '[epbd_store_credit]' ); ?>

                <h2 id="profile" style="margin-top:32px">👤 প্রোফাইল</h2>
                <?php
                $__verified   = (string) get_user_meta( $user->ID, 'prolex_email_verified', true );
                $__is_verified = ( $__verified === '' || $__verified === '1' ); // empty = legacy verified
                $__phone      = (string) get_user_meta( $user->ID, 'prolex_phone',   true );
                $__address    = (string) get_user_meta( $user->ID, 'prolex_address', true );
                $__credit_bal = function_exists( 'epbd_credit_get_balance' ) ? (float) epbd_credit_get_balance( $user->ID ) : 0;
                $__avatar     = get_avatar_url( $user->ID, array( 'size' => 160, 'default' => 'mp' ) );
                $__joined_ts  = strtotime( $user->user_registered );
                $__member_days = $__joined_ts ? max( 1, (int) floor( ( current_time( 'timestamp' ) - $__joined_ts ) / DAY_IN_SECONDS ) ) : 0;
                ?>
                <div class="pp-profile-card">
                    <div class="pp-profile-card__head">
                        <img class="pp-profile-card__avatar" src="<?php echo esc_url( $__avatar ); ?>" alt="<?php echo esc_attr( $user->display_name ); ?>" width="96" height="96" loading="lazy" referrerpolicy="no-referrer">
                        <div class="pp-profile-card__id">
                            <h3 class="pp-profile-card__name"><?php echo esc_html( $user->display_name ?: $user->user_email ); ?></h3>
                            <p class="pp-profile-card__email">
                                ✉ <?php echo esc_html( $user->user_email ); ?>
                                <?php if ( $__is_verified ) : ?>
                                    <span class="pp-badge pp-badge--ok" title="ইমেইল ভেরিফাইড">✓ ভেরিফাইড</span>
                                <?php else : ?>
                                    <span class="pp-badge pp-badge--warn">⚠ unverified</span>
                                <?php endif; ?>
                            </p>
                            <p class="pp-profile-card__meta">
                                সদস্য — <?php echo esc_html( date_i18n( get_option( 'date_format' ), $__joined_ts ) ); ?>
                                &nbsp;•&nbsp; <?php echo esc_html( number_format_i18n( $__member_days ) ); ?> দিন
                            </p>
                        </div>
                    </div>

                    <div class="pp-profile-card__stats">
                        <div class="pp-pstat"><span>মোট অর্ডার</span><strong><?php echo esc_html( number_format_i18n( $sum_count ) ); ?></strong></div>
                        <div class="pp-pstat"><span>মোট খরচ</span><strong><?php echo esc_html( $sum_currency . number_format_i18n( $sum_total, 0 ) ); ?></strong></div>
                        <div class="pp-pstat"><span>Store Credit</span><strong><?php echo esc_html( $sum_currency . number_format_i18n( $__credit_bal, 0 ) ); ?></strong></div>
                        <div class="pp-pstat"><span>সম্পন্ন</span><strong><?php echo esc_html( number_format_i18n( $sum_completed ) ); ?></strong></div>
                    </div>
                </div>

                <div class="pp-profile-forms">
                    <form method="post" action="<?php echo esc_url( prolex_account_url() ); ?>" class="pp-form pp-form--card">
                        <h4>📝 প্রোফাইল তথ্য আপডেট</h4>
                        <?php wp_nonce_field( 'prolex_update_profile' ); ?>
                        <input type="hidden" name="prolex_action" value="update_profile">
                        <label>প্রদর্শিত নাম
                            <input type="text" name="display_name" required minlength="2" maxlength="60" value="<?php echo esc_attr( $user->display_name ); ?>" autocomplete="name">
                        </label>
                        <label>ইমেইল <small>(পরিবর্তন করতে support এ যোগাযোগ করুন)</small>
                            <input type="email" value="<?php echo esc_attr( $user->user_email ); ?>" disabled>
                        </label>
                        <label>ফোন / WhatsApp
                            <input type="tel" name="phone" maxlength="24" placeholder="+880 1XXX-XXXXXX" value="<?php echo esc_attr( $__phone ); ?>" autocomplete="tel">
                        </label>
                        <label>ঠিকানা
                            <textarea name="address" rows="2" maxlength="300" placeholder="বিলিং/যোগাযোগের ঠিকানা" autocomplete="street-address"><?php echo esc_textarea( $__address ); ?></textarea>
                        </label>
                        <button type="submit" class="ph-btn ph-btn--primary">💾 সেভ করুন</button>
                    </form>

                    <form method="post" action="<?php echo esc_url( prolex_account_url() ); ?>" class="pp-form pp-form--card">
                        <h4>🔐 পাসওয়ার্ড পরিবর্তন</h4>
                        <?php wp_nonce_field( 'prolex_change_password' ); ?>
                        <input type="hidden" name="prolex_action" value="change_password">
                        <label>বর্তমান পাসওয়ার্ড
                            <input type="password" name="current_password" required autocomplete="current-password">
                        </label>
                        <label>নতুন পাসওয়ার্ড <small>(কমপক্ষে ৮ অক্ষর)</small>
                            <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
                        </label>
                        <label>আবার লিখুন
                            <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
                        </label>
                        <button type="submit" class="ph-btn ph-btn--primary">🔑 পাসওয়ার্ড আপডেট</button>
                    </form>
                </div>
                <?php endif; // support tab vs default ?>
            </section>
        </div>

    <?php else : ?>

        <header class="pp-account__head">
            <p class="ph-head__eyebrow"><?php echo esc_html( $__out_eyebrow ); ?></p>
            <h1><?php echo esc_html( $__out_title ); ?></h1>
            <p class="pp-account__sub"><?php echo esc_html( $__out_sub ); ?></p>
        </header>

        <div class="pp-auth">
            <nav class="pp-auth__tabs" role="tablist">
                <a href="<?php echo esc_url( add_query_arg( 'tab', 'login', prolex_account_url() ) ); ?>" class="pp-auth__tab<?php echo $tab === 'login' ? ' is-active' : ''; ?>" role="tab">লগইন</a>
                <a href="<?php echo esc_url( add_query_arg( 'tab', 'register', prolex_account_url() ) ); ?>" class="pp-auth__tab<?php echo $tab === 'register' ? ' is-active' : ''; ?>" role="tab">রেজিস্ট্রেশন</a>
            </nav>

            <?php if ( $err === 'login' ) : ?><div class="pp-alert pp-alert--error">⚠ ভুল ইমেইল/পাসওয়ার্ড। আবার চেষ্টা করুন।</div><?php endif; ?>
            <?php if ( $err === 'reg' )   : ?><div class="pp-alert pp-alert--error">⚠ রেজিস্ট্রেশনে সমস্যা — সব ফিল্ড সঠিকভাবে পূরণ করুন (পাসওয়ার্ড ≥ ৬ অক্ষর)।</div><?php endif; ?>
            <?php if ( $notice === 'verify_sent' ) : ?>
                <div class="pp-alert pp-alert--success">
                    ✉️ ভেরিফিকেশন ইমেইল পাঠানো হয়েছে<?php echo $prefill_email ? ' — <strong>' . esc_html( $prefill_email ) . '</strong>' : ''; ?>। ইনবক্স (এবং স্প্যাম/জাঙ্ক ফোল্ডার) চেক করুন এবং লিংকে ক্লিক করে অ্যাকাউন্ট অ্যাক্টিভেট করুন।
                </div>
            <?php endif; ?>
            <?php if ( $notice === 'verified' ) : ?>
                <div class="pp-alert pp-alert--success">✅ ইমেইল ভেরিফাই সম্পন্ন — এবার লগইন করুন।</div>
            <?php endif; ?>
            <?php if ( $notice === 'verify_bad' ) : ?>
                <div class="pp-alert pp-alert--error">⚠ ভেরিফিকেশন লিংকটি অবৈধ বা মেয়াদোত্তীর্ণ। নিচে ইমেইল দিয়ে আবার পাঠান।</div>
            <?php endif; ?>
            <?php if ( $unverified ) : ?>
                <div class="pp-alert pp-alert--error">
                    ⚠ এই অ্যাকাউন্টের ইমেইল এখনো ভেরিফাই করা হয়নি।
                    <form method="post" action="<?php echo esc_url( prolex_account_url() ); ?>" style="display:inline;margin-left:8px">
                        <?php wp_nonce_field( 'prolex_resend_verify' ); ?>
                        <input type="hidden" name="prolex_action" value="resend_verify">
                        <input type="hidden" name="email" value="<?php echo esc_attr( $unverified ); ?>">
                        <button type="submit" class="pp-linkbtn"><strong>ভেরিফিকেশন ইমেইল আবার পাঠান</strong></button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ( $tab === 'login' ) : ?>
                <form method="post" action="<?php echo esc_url( prolex_account_url() ); ?>" class="pp-form">
                    <?php wp_nonce_field( 'prolex_login' ); ?>
                    <input type="hidden" name="prolex_action" value="login">
                    <input type="hidden" name="redirect_to"  value="<?php echo esc_attr( $redirect ); ?>">
                    <label>ইমেইল<input type="email"    name="email"    required autocomplete="email" value="<?php echo esc_attr( $prefill_email ); ?>"></label>
                    <label>পাসওয়ার্ড<input type="password" name="password" required autocomplete="current-password"></label>
                    <button type="submit" class="ph-btn ph-btn--primary ph-btn--block">লগইন</button>
                    <p class="pp-form__hint"><a href="<?php echo esc_url( wp_lostpassword_url( prolex_account_url() ) ); ?>">পাসওয়ার্ড ভুলে গেছেন?</a></p>
                </form>
                <form method="post" action="<?php echo esc_url( prolex_account_url() ); ?>" class="pp-form" style="margin-top:10px;display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                    <?php wp_nonce_field( 'prolex_resend_verify' ); ?>
                    <input type="hidden" name="prolex_action" value="resend_verify">
                    <small style="color:#475569">ভেরিফিকেশন ইমেইল পাননি?</small>
                    <input type="email" name="email" placeholder="আপনার ইমেইল" required style="flex:1;min-width:180px">
                    <button type="submit" class="ph-btn ph-btn--ghost">আবার পাঠান</button>
                </form>
            <?php else : ?>
                <form method="post" action="<?php echo esc_url( prolex_account_url() ); ?>" class="pp-form">
                    <?php wp_nonce_field( 'prolex_register' ); ?>
                    <input type="hidden" name="prolex_action" value="register">
                    <input type="hidden" name="redirect_to"  value="<?php echo esc_attr( $redirect ); ?>">
                    <label>নাম<input type="text"     name="name"     required autocomplete="name"></label>
                    <label>ইমেইল<input type="email"    name="email"    required autocomplete="email"></label>
                    <label>পাসওয়ার্ড <small>(কমপক্ষে ৬ অক্ষর)</small><input type="password" name="password" required minlength="6" autocomplete="new-password"></label>
                    <button type="submit" class="ph-btn ph-btn--primary ph-btn--block">অ্যাকাউন্ট তৈরি করুন</button>
                    <p class="pp-form__hint">রেজিস্টার করে আপনি আমাদের <a href="<?php echo esc_url( home_url( '/terms-conditions/' ) ); ?>">শর্তাবলী</a> ও <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">গোপনীয়তা নীতি</a> মেনে নিচ্ছেন।</p>
                </form>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    </div>
</main>
<?php get_footer();
