<?php
/**
 * Themes Plugin — Checkout body partial. v3.5.99 — removed mortality notice, collapsed coupon,
 * accessibility label-for/id pairing on every input.
 * v3.9.19 — Visual polish: sticky summary, modern focus rings, polished payment cards,
 *           trust row above CTA, refined totals hierarchy, mobile tightening, safer WA builder.
 */
if ( ! defined( "ABSPATH" ) ) exit;
$user      = is_user_logged_in() ? wp_get_current_user() : null;
$name      = $user ? $user->display_name : '';
$email     = $user ? $user->user_email   : '';
$wa_admin  = get_theme_mod( 'prolex_whatsapp', '+8801919052411' );
$bkash     = get_theme_mod( 'prolex_bkash',  '01919052411' );
$nagad     = get_theme_mod( 'prolex_nagad',  '01919052411' );
$rocket    = get_theme_mod( 'prolex_rocket', '01919052411' );
$bank      = get_theme_mod( 'prolex_bank_info', 'ব্যাংক • A/C: 1234567890 • Branch: Dhaka' );

/* Payment methods — driven by Customizer so admin can enable/disable each
 * channel without editing code. Default: only bKash + Nagad active.
 * Catalogue:
 *   key => [ label, detail string, badge class ]
 * Admin toggles live in Appearance → Customize → Checkout: Payment Methods.
 */
$__pay_catalog = array(
    'bkash'  => array( '📱 bKash',            $bkash  . ' (Send Money)', 'bkash',  get_theme_mod( 'prolex_pay_bkash_logo',  '' ) ),
    'nagad'  => array( '📱 Nagad',            $nagad,                    'nagad',  get_theme_mod( 'prolex_pay_nagad_logo',  '' ) ),
    'rocket' => array( '📱 Rocket',           $rocket,                   'rocket', get_theme_mod( 'prolex_pay_rocket_logo', '' ) ),
    'bank'   => array( '🏦 ব্যাংক ট্রান্সফার', $bank,                    'bank',   get_theme_mod( 'prolex_pay_bank_logo',   '' ) ),
);
$__pay_enabled = array(
    'bkash'  => (bool) get_theme_mod( 'prolex_pay_bkash',  true ),
    'nagad'  => (bool) get_theme_mod( 'prolex_pay_nagad',  true ),
    'rocket' => (bool) get_theme_mod( 'prolex_pay_rocket', false ),
    'bank'   => (bool) get_theme_mod( 'prolex_pay_bank',   false ),
);
/* Filter for programmatic overrides (e.g. per-product gateway control). */
$__pay_enabled = apply_filters( 'prolex_checkout_enabled_methods', $__pay_enabled );
/* Safety: never render an empty payment block — fall back to bKash. */
if ( ! array_filter( $__pay_enabled ) ) { $__pay_enabled['bkash'] = true; }
$err       = isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : '';
$wa_digits = preg_replace( '/\D+/', '', $wa_admin );

$__pid      = get_queried_object_id();
$__title    = $__pid ? get_the_title( $__pid ) : '';
$__eyebrow  = $__pid ? trim( (string) get_post_meta( $__pid, '_prolex_eyebrow', true ) ) : '';
/* Strip shortcodes from the excerpt fallback so literal text like "[epbd_checkout]"
 * never leaks into the subtitle line. */
$__sub_raw  = $__pid ? (string) get_the_excerpt( $__pid ) : '';
$__sub_raw  = strip_shortcodes( $__sub_raw );
$__sub_raw  = preg_replace( '/\[\/?(?:epbd|prolex)_checkout(?:\s[^\]]*)?\]/i', '', $__sub_raw );
$__subtitle = trim( wp_strip_all_tags( $__sub_raw ) );
if ( $__title === '' )    { $__title    = 'অর্ডার সম্পন্ন করুন'; }
if ( $__eyebrow === '' )  { $__eyebrow  = 'চেকআউট'; }
if ( $__subtitle === '' ) { $__subtitle = 'আপনার তথ্য ও পেমেন্ট কনফার্ম করুন। ৫–১৫ মিনিটে ডেলিভারি ইমেইল পাবেন।'; }

/* Optional checkout notice — empty by default. Admin can set via
 * Appearance → Customize → Checkout: Notice if they ever want one. */
$__notice_title = get_theme_mod( 'prolex_checkout_notice_title', '' );
$__notice_body  = get_theme_mod( 'prolex_checkout_notice_body', '' );
?>
<section id="primary" class="pp-checkout" data-checkout-root>
    <div class="ph-container">

        <?php if ( ! $user ) : ?>
            <div class="pp-checkout__loginbar" role="note">
                <span class="pp-checkout__loginbar-icon" aria-hidden="true">👤</span>
                <span class="pp-checkout__loginbar-text">ইতিমধ্যে অ্যাকাউন্ট আছে?</span>
                <a class="pp-checkout__loginbar-cta" href="<?php echo esc_url( add_query_arg( 'redirect_to', urlencode( prolex_checkout_url() ), prolex_account_url() ) ); ?>">লগইন করুন →</a>
                <span class="pp-checkout__loginbar-hint">আপনার তথ্য অটো-ফিল হবে</span>
            </div>
        <?php endif; ?>

        <header class="pp-checkout__head">
            <p class="ph-head__eyebrow"><?php echo esc_html( $__eyebrow ); ?></p>
            <h1><?php echo esc_html( $__title ); ?></h1>
            <p class="pp-checkout__sub"><?php echo esc_html( $__subtitle ); ?></p>
        </header>

        <?php if ( $err ) : ?><div class="pp-alert pp-alert--error">⚠ <?php echo esc_html( str_replace( '|', ' / ', $err ) ); ?></div><?php endif; ?>

        <div class="pp-checkout__grid">

            <form id="pp-checkout-form" method="post" action="<?php echo esc_url( prolex_checkout_url() ); ?>" class="pp-checkout__form pp-form">
                <?php wp_nonce_field( 'prolex_place_order' ); ?>
                <input type="hidden" name="prolex_action" value="place_order">
                <input type="hidden" name="cart_json" id="pp-checkout-cart-json" value="[]">

                <fieldset>
                    <legend>আপনার তথ্য</legend>
                    <label for="ppco-name">পূর্ণ নাম <span class="req">*</span><input id="ppco-name" type="text" name="name" required autocomplete="name" value="<?php echo esc_attr( $name ); ?>"></label>
                    <div class="pp-form__row">
                        <label for="ppco-email">ইমেইল <span class="req">*</span><input id="ppco-email" type="email" name="email" required autocomplete="email" value="<?php echo esc_attr( $email ); ?>"></label>
                        <label for="ppco-phone">ফোন/WhatsApp <span class="req">*</span><input id="ppco-phone" type="tel" name="phone" required autocomplete="tel" inputmode="numeric" pattern="01[3-9][0-9]{8}" minlength="11" maxlength="11" title="বাংলাদেশি মোবাইল নাম্বার (যেমন: 01712345678)" placeholder="01XXXXXXXXX"></label>
                    </div>
                </fieldset>

                <details class="pp-form__details">
                    <summary><strong>অতিরিক্ত হোস্টিং / cPanel তথ্য</strong> <small>(ঐচ্ছিক — শুধু প্রয়োজনে দিন)</small></summary>
                    <div class="pp-form__details-body">
                        <p class="pp-form__hint">নিচের তথ্যগুলো ঐচ্ছিক — উপরের “সাইট অ্যাক্সেস তথ্য” ব্যবহার করলে সাধারণত এগুলো লাগে না। যদি cPanel/FTP বা হোস্টিং প্যানেলে কাজ দরকার হয়, তবেই দিন। কাজ শেষে অবশ্যই পাসওয়ার্ড পরিবর্তন করে নেবেন।</p>
                        <div class="pp-form__row">
                            <label for="ppco-cpuser">cPanel / FTP ইউজার <input id="ppco-cpuser" type="text" name="cp_user" autocomplete="off"></label>
                            <label for="ppco-cppass">cPanel / FTP পাসওয়ার্ড <input id="ppco-cppass" type="text" name="cp_pass" autocomplete="off"></label>
                        </div>
                        <label for="ppco-hosturl">হোস্টিং প্যানেল URL (ঐচ্ছিক) <input id="ppco-hosturl" type="url" name="host_url" placeholder="https://cpanel.yoursite.com:2083"></label>
                        <label for="ppco-accessnote">অতিরিক্ত নির্দেশনা <textarea id="ppco-accessnote" name="access_note" rows="2" placeholder="যেমন: 2FA কোডের জন্য আমাকে নক করুন"></textarea></label>
                    </div>
                </details>

                <fieldset>
                    <legend>পেমেন্ট মেথড <span class="req">*</span></legend>
                    <div class="pp-pay">
                        <?php $__first = true; foreach ( $__pay_catalog as $__pm_key => $__pm ) :
                            if ( empty( $__pay_enabled[ $__pm_key ] ) ) continue;
                            $__checked = $__first ? ' checked' : ''; $__first = false;
                            $__logo    = isset( $__pm[3] ) ? $__pm[3] : ''; ?>
                            <label class="pp-pay__opt">
                                <input type="radio" name="method" value="<?php echo esc_attr( $__pm_key ); ?>"<?php echo $__checked; ?>>
                                <span class="pp-pay__opt-label">
                                    <?php if ( $__logo ) : ?>
                                        <img class="pp-pay__opt-logo" src="<?php echo esc_url( $__logo ); ?>" alt="<?php echo esc_attr( wp_strip_all_tags( $__pm[0] ) ); ?>" loading="lazy" width="28" height="28">
                                    <?php endif; ?>
                                    <?php echo esc_html( $__pm[0] ); ?>
                                </span>
                                <small><?php echo esc_html( $__pm[1] ); ?></small>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <label for="ppco-txn">ট্রানজেকশন আইডি / রেফারেন্স <small>(পেমেন্ট করার পর)</small><input id="ppco-txn" type="text" name="txn" placeholder="যেমন: TXN12345"></label>
                    <label for="ppco-note">অতিরিক্ত নোট<textarea id="ppco-note" name="note" rows="2" placeholder="কোনো বিশেষ নির্দেশনা থাকলে লিখুন"></textarea></label>
                </fieldset>

                <input type="hidden" name="coupon_code"   id="pp-co-code"   value="">
                <input type="hidden" name="coupon_amount" id="pp-co-amount" value="0">

                <ul class="pp-trust-row" aria-label="নিরাপত্তা ও গ্যারান্টি">
                    <li>SSL সিকিউর</li>
                    <li>ইনস্ট্যান্ট ডেলিভারি</li>
                    <li>৩০ দিন রিফান্ড</li>
                    <li>বাংলা সাপোর্ট</li>
                </ul>

                <button type="submit" class="ph-btn ph-btn--primary ph-btn--block" id="pp-checkout-submit" disabled>
                    অর্ডার কনফার্ম করুন
                </button>
                <div class="pp-checkout__or"><span>অথবা</span></div>
                <a href="#" id="pp-checkout-wa" class="ph-btn ph-btn--whatsapp ph-btn--block" data-wa="<?php echo esc_attr( $wa_digits ); ?>" aria-disabled="true">
                    📱 WhatsApp এ অর্ডার করুন
                </a>
                <p class="pp-form__hint">ওয়েবসাইটে কনফার্ম করলে ইমেইল কনফার্মেশন আসবে। WhatsApp বেছে নিলে কার্ট সহ মেসেজ অটো-তৈরি হবে।</p>
            </form>

            <aside class="pp-checkout__summary">
                <?php if ( trim( (string) $__notice_body ) !== '' ) : ?>
                <div class="pp-checkout__notice" role="note" aria-label="বিশেষ নোটিশ">
                    <?php if ( trim( (string) $__notice_title ) !== '' ) : ?>
                        <h3 class="pp-checkout__notice-title"><?php echo esc_html( $__notice_title ); ?></h3>
                    <?php endif; ?>
                    <div class="pp-checkout__notice-body">
                        <?php echo wp_kses_post( wpautop( $__notice_body ) ); ?>
                    </div>
                </div>
                <?php endif; ?>
                <h2>অর্ডার সারাংশ</h2>
                <div id="pp-checkout-items" class="pp-checkout__items">
                    <p class="pp-checkout__loading">লোড হচ্ছে…</p>
                </div>
                <details class="pp-coupon" id="pp-coupon" aria-hidden="true">
                    <summary class="pp-coupon__label" id="pp-coupon-summary" role="button" aria-controls="pp-coupon-body" aria-expanded="false" aria-disabled="true">কুপন কোড আছে? <span class="pp-coupon__chev" aria-hidden="true">▾</span></summary>
                    <div class="pp-coupon__body" id="pp-coupon-body" role="region" aria-labelledby="pp-coupon-summary">
                    <div class="pp-coupon__row">
                        <label for="pp-coupon-input" class="pp-sr-only">কুপন কোড</label>
                        <input type="text" id="pp-coupon-input" placeholder="যেমন: WELCOME10" autocomplete="off">
                        <button type="button" id="pp-coupon-apply" class="ph-btn ph-btn--ghost">অ্যাপ্লাই</button>
                    </div>
                    <p class="pp-coupon__msg" id="pp-coupon-msg" hidden></p>
                    </div>
                </details>
                <div class="pp-checkout__totals">
                    <div><span>মোট আইটেম</span><strong id="pp-checkout-count">০</strong></div>
                    <div><span>সাবটোটাল</span><strong>৳<span id="pp-checkout-sub">০</span></strong></div>
                    <div id="pp-checkout-disc-row" hidden><span>টিয়ার ডিসকাউন্ট (<span id="pp-checkout-disc-pct">০</span>%)</span><strong class="pp-text-success">−৳<span id="pp-checkout-disc">০</span></strong></div>
                    <div id="pp-checkout-coupon-row" hidden><span>কুপন (<span id="pp-checkout-coupon-code">—</span>)</span><strong class="pp-text-success">-৳<span id="pp-checkout-coupon-amt">০</span></strong></div>
                    <div id="pp-checkout-savings-row" class="pp-checkout__savings" hidden><span>💰 আপনি সাশ্রয় করছেন</span><strong class="pp-text-success">৳<span id="pp-checkout-savings">০</span></strong></div>
                    <div class="pp-checkout__grand"><span>সর্বমোট</span><strong>৳<span id="pp-checkout-total">০</span></strong></div>
                    <div id="pp-checkout-progress" class="pp-progress" hidden>
                        <div class="pp-progress__bar"><span id="pp-checkout-progress-fill" style="width:0%"></span></div>
                        <p id="pp-checkout-progress-label" class="pp-progress__label"></p>
                    </div>
                    <p id="pp-checkout-tier" class="pp-checkout__tier" hidden></p>
                </div>
                <p class="pp-checkout__safe">আপনার তথ্য সম্পূর্ণ নিরাপদ — শুধু অর্ডার প্রসেসিংয়ে ব্যবহৃত হবে।</p>

                <section class="pp-trust" aria-label="পেমেন্ট নিরাপত্তা">
                    <p class="pp-trust__title">১০০% সিকিউর পেমেন্ট</p>
                    <div class="pp-trust__logos" aria-hidden="true">
                        <?php
                        $__trust_logos = array(
                            'bkash'  => array( $__pay_catalog['bkash'][3]  ?? '', 'bKash'  ),
                            'nagad'  => array( $__pay_catalog['nagad'][3]  ?? '', 'Nagad'  ),
                            'rocket' => array( $__pay_catalog['rocket'][3] ?? '', 'Rocket' ),
                            'card'   => array( get_theme_mod( 'prolex_pay_card_logo', '' ), 'Card' ),
                        );
                        foreach ( $__trust_logos as $__k => $__t ) :
                            if ( ! empty( $__t[0] ) ) : ?>
                                <img src="<?php echo esc_url( $__t[0] ); ?>" alt="<?php echo esc_attr( $__t[1] ); ?>" loading="lazy" width="44" height="28">
                            <?php else : ?>
                                <span class="pp-trust__chip"><?php echo esc_html( $__t[1] ); ?></span>
                            <?php endif;
                        endforeach; ?>
                    </div>
                    <p class="pp-trust__links">
                        <a href="<?php echo esc_url( get_theme_mod( 'prolex_refund_url', home_url( '/refund-policy/' ) ) ); ?>">রিফান্ড পলিসি</a>
                        <span aria-hidden="true">·</span>
                        <a href="<?php echo esc_url( get_theme_mod( 'prolex_privacy_url', home_url( '/privacy-policy/' ) ) ); ?>">গোপনীয়তা</a>
                    </p>
                </section>
            </aside>

        </div>
    </div>
</section>

<script>
</script>
<style>
.pp-checkout__notice{
  background:linear-gradient(180deg,#fff7ed 0%,#fffbeb 100%);
  border:1px solid #fcd34d;
  border-left:5px solid #d97706;
  border-radius:10px;
  padding:14px 16px;
  margin:0 0 16px;
  box-shadow:0 2px 8px rgba(217,119,6,.08);
}
.pp-checkout__notice-title{
  margin:0 0 8px;
  font-size:15px;
  font-weight:700;
  color:#92400e;
  line-height:1.4;
}
.pp-checkout__notice-body{
  font-size:13.5px;
  line-height:1.7;
  color:#7c2d12;
}
.pp-checkout__notice-body p{margin:0 0 8px}
.pp-checkout__notice-body p:last-child{margin-bottom:0}

/* Top login bar */
.pp-checkout__loginbar{
  display:flex;align-items:center;flex-wrap:wrap;gap:10px;
  margin:0 0 18px;padding:10px 14px;
  background:linear-gradient(180deg,#eff6ff 0%,#e0e7ff 100%);
  border:1px solid #c7d2fe;border-radius:10px;
  font-size:14px;color:#1e3a8a;
}
.pp-checkout__loginbar-icon{font-size:18px;line-height:1}
.pp-checkout__loginbar-text{font-weight:600}
.pp-checkout__loginbar-cta{
  font-weight:700;color:#4338ca;text-decoration:none;
  padding:4px 10px;border-radius:6px;background:#fff;
  border:1px solid #c7d2fe;transition:all .15s;
}
.pp-checkout__loginbar-cta:hover{background:#4338ca;color:#fff;border-color:#4338ca}
.pp-checkout__loginbar-hint{font-size:12.5px;color:#475569;margin-left:auto}
@media(max-width:560px){
  .pp-checkout__loginbar-hint{margin-left:0;flex:1 0 100%}
}

/* Rich empty cart state */
.pp-empty--rich{
  text-align:center;padding:28px 18px;
  background:linear-gradient(180deg,#f8fafc 0%,#f1f5f9 100%);
  border:1px dashed #cbd5e1;border-radius:12px;
}
.pp-empty__icon{font-size:42px;line-height:1;margin-bottom:8px}
.pp-empty__title{margin:0 0 6px;font-size:15px;font-weight:700;color:#0f172a}
.pp-empty__sub{margin:0 0 14px;font-size:13px;line-height:1.6;color:#475569}
.pp-empty__actions{display:flex;gap:8px;justify-content:center;flex-wrap:wrap}
.pp-empty__actions .ph-btn{font-size:13px;padding:8px 14px}

/* Collapsible coupon (default closed) */
.pp-coupon{margin:14px 0;border:1px solid #e2e8f0;border-radius:10px;background:#fafafa}
.pp-coupon>summary{
  cursor:pointer;list-style:none;padding:10px 14px;
  font-size:13.5px;font-weight:600;color:#0f172a;
  display:flex;align-items:center;justify-content:space-between;
}
.pp-coupon>summary::-webkit-details-marker{display:none}
.pp-coupon__chev{transition:transform .2s;font-size:14px;color:#64748b}
.pp-coupon[open]>summary .pp-coupon__chev{transform:rotate(180deg)}
.pp-coupon .pp-coupon__row{display:flex;gap:8px;padding:0 14px 12px}
.pp-coupon .pp-coupon__row input{flex:1;min-width:0}
.pp-coupon .pp-coupon__msg{padding:0 14px 12px;margin:0;font-size:12.5px}

/* Visually-hidden helper for screen readers */
.pp-sr-only{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}

/* ===== v3.9.19 polish ===== */

/* Soft surface + sticky on desktop for the order summary */
.pp-checkout__summary{
  background:#fff;
  border:1px solid #e2e8f0;
  border-radius:14px;
  padding:18px 18px 16px;
  box-shadow:0 1px 2px rgba(15,23,42,.04), 0 8px 24px -12px rgba(15,23,42,.08);
}
@media(min-width:961px){
  .pp-checkout__summary{position:sticky;top:88px;align-self:start}
}
.pp-checkout__summary h2{
  margin:0 0 12px;font-size:16px;font-weight:700;color:#0f172a;
  letter-spacing:.1px;
}

/* Form card surface for fieldsets */
.pp-checkout__form fieldset{
  background:#fff;border:1px solid #e2e8f0;border-radius:14px;
  padding:16px 18px 14px;margin:0 0 14px;
  box-shadow:0 1px 2px rgba(15,23,42,.04);
}
.pp-checkout__form fieldset legend{
  font-size:14px;font-weight:700;color:#0f172a;padding:0 6px;
}

/* Modern focus ring on inputs/textarea/select */
.pp-checkout__form input[type=text],
.pp-checkout__form input[type=email],
.pp-checkout__form input[type=tel],
.pp-checkout__form input[type=url],
.pp-checkout__form textarea,
.pp-coupon input{
  transition:border-color .15s, box-shadow .15s, background .15s;
}
.pp-checkout__form input:focus,
.pp-checkout__form textarea:focus,
.pp-coupon input:focus{
  outline:none;
  border-color:#4f46e5;
  box-shadow:0 0 0 3px rgba(79,70,229,.18);
  background:#fff;
}
.pp-checkout__form input:invalid:not(:placeholder-shown){
  border-color:#ef4444;
}
.pp-checkout__form input:invalid:not(:placeholder-shown):focus{
  box-shadow:0 0 0 3px rgba(239,68,68,.18);
}
.req{color:#dc2626;font-weight:700;margin-left:2px}

/* Payment method as selectable cards */
.pp-pay{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin:6px 0 12px}
.pp-pay__opt{
  position:relative;display:flex;flex-direction:column;gap:4px;
  padding:12px 14px;background:#fff;
  border:1.5px solid #e2e8f0;border-radius:12px;cursor:pointer;
  transition:all .15s ease;
}
.pp-pay__opt:hover{border-color:#a5b4fc;background:#f8fafc;transform:translateY(-1px)}
.pp-pay__opt input[type=radio]{position:absolute;opacity:0;pointer-events:none}
.pp-pay__opt:has(input[type=radio]:checked){
  border-color:#4f46e5;background:#eef2ff;
  box-shadow:0 0 0 3px rgba(79,70,229,.12);
}
.pp-pay__opt-label{display:flex;align-items:center;gap:8px;font-weight:600;color:#0f172a;font-size:14px}
.pp-pay__opt small{color:#64748b;font-size:12.5px;line-height:1.4}

/* Trust row above CTA */
.pp-trust-row{
  list-style:none;margin:14px 0 12px;padding:10px 12px;
  display:flex;flex-wrap:wrap;gap:8px 14px;justify-content:center;
  background:linear-gradient(180deg,#f0fdf4 0%,#ecfdf5 100%);
  border:1px solid #bbf7d0;border-radius:10px;
  font-size:12.5px;color:#065f46;font-weight:600;
}
.pp-trust-row li{display:inline-flex;align-items:center;gap:5px}

/* CTA polish — hover lift, focus ring, smooth disabled */
#pp-checkout-submit{
  margin-top:4px;padding:14px 18px;font-size:15px;font-weight:700;
  border-radius:12px;transition:all .18s ease;
  box-shadow:0 4px 14px -4px rgba(79,70,229,.4);
}
#pp-checkout-submit:not(:disabled):hover{transform:translateY(-1px);box-shadow:0 8px 20px -6px rgba(79,70,229,.5)}
#pp-checkout-submit:focus-visible{outline:none;box-shadow:0 0 0 3px rgba(79,70,229,.35), 0 4px 14px -4px rgba(79,70,229,.4)}
#pp-checkout-submit:disabled{opacity:.55;cursor:not-allowed;box-shadow:none}
#pp-checkout-wa{margin-top:8px;padding:12px 18px;font-weight:700;border-radius:12px}
#pp-checkout-wa[aria-disabled=true]{opacity:.5;pointer-events:none}

/* "অথবা" divider polish */
.pp-checkout__or{position:relative;text-align:center;margin:12px 0 4px;color:#94a3b8;font-size:12.5px}
.pp-checkout__or::before,.pp-checkout__or::after{
  content:"";position:absolute;top:50%;width:42%;height:1px;background:#e2e8f0;
}
.pp-checkout__or::before{left:0}.pp-checkout__or::after{right:0}
.pp-checkout__or span{position:relative;background:#fff;padding:0 10px}

/* Totals — clearer hierarchy with divider above grand total */
.pp-checkout__totals{padding-top:6px}
.pp-checkout__totals>div{
  display:flex;justify-content:space-between;align-items:center;
  padding:7px 0;font-size:13.5px;color:#334155;
}
.pp-checkout__totals>div strong{color:#0f172a;font-weight:700}
.pp-checkout__totals .pp-text-success{color:#059669}
.pp-checkout__savings{
  background:linear-gradient(90deg,#ecfdf5,#f0fdf4);
  border-radius:8px;padding:7px 10px!important;margin-top:4px;
}
.pp-checkout__grand{
  margin-top:8px;padding-top:12px!important;
  border-top:1.5px dashed #e2e8f0;
  font-size:16px!important;
}
.pp-checkout__grand strong{font-size:18px;color:#4f46e5!important}
.pp-checkout__tier{
  margin:10px 0 0;padding:8px 10px;border-radius:8px;
  background:#fffbeb;border:1px solid #fde68a;color:#92400e;
  font-size:12.5px;line-height:1.45;
}
.pp-checkout__tier.is-active{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}

/* Safe note */
.pp-checkout__safe{
  margin:12px 0 0;text-align:center;font-size:12px;color:#64748b;
  padding:8px 10px;border-top:1px dashed #e2e8f0;
}

/* Mobile tightening */
@media(max-width:640px){
  .pp-checkout__summary{padding:14px;border-radius:12px}
  .pp-checkout__form fieldset{padding:14px;border-radius:12px}
  .pp-pay{grid-template-columns:1fr}
  .pp-trust-row{font-size:12px;gap:6px 12px;padding:8px 10px}
  #pp-checkout-submit{padding:13px 16px;font-size:14.5px}
}

/* ============================================================
 * v3.9.23 — Brand-aligned dark surface + orange CTA polish.
 * Tokens are CSS vars so site owner can override from Customizer:
 *   --pp-brand:  primary orange  (#FF6B2C default)
 *   --pp-surface: card background
 *   --pp-border:  subtle hairline
 *   --pp-label:   form label color
 * ============================================================ */
.pp-checkout{
  --pp-brand: <?php echo esc_html( get_theme_mod( 'prolex_brand_color', '#FF6B2C' ) ); ?>;
  --pp-brand-hover: #E55A20;
  --pp-surface: #0F172A;
  --pp-surface-elev: #1E293B;
  --pp-border: rgba(255,255,255,0.10);
  --pp-text: #F1F5F9;
  --pp-text-muted: #94A3B8;
  --pp-label: #E5E7EB;
}
/* Typography hierarchy: heading 20/600, body 14/400 */
.pp-checkout, .pp-checkout p, .pp-checkout small, .pp-checkout label,
.pp-checkout input, .pp-checkout textarea, .pp-checkout select{
  font-size:14px; line-height:1.55; font-weight:400;
}
.pp-checkout h1, .pp-checkout h2, .pp-checkout h3,
.pp-checkout fieldset legend, .pp-checkout .pp-coupon__label,
.pp-checkout .pp-form__details > summary strong{
  font-size:20px; font-weight:600; line-height:1.3; color:var(--pp-text); letter-spacing:.1px;
}
.pp-checkout fieldset legend{ font-size:16px; }
/* Card surfaces — dark, generous padding, 32px section gap */
.pp-checkout__form, .pp-checkout__summary{
  background:var(--pp-surface); color:var(--pp-text);
  border:1px solid var(--pp-border); border-radius:16px; padding:24px;
}
.pp-checkout__grid{ gap:32px; }
.pp-checkout__form fieldset, .pp-checkout .pp-form__details{
  background:var(--pp-surface-elev); border:1px solid var(--pp-border);
  border-radius:12px; padding:24px; margin:0 0 24px; box-shadow:none;
}
.pp-checkout__form fieldset:last-of-type{ margin-bottom:8px; }
/* Labels */
.pp-checkout label{ color:var(--pp-label); font-size:13px; font-weight:500; }
.pp-checkout small, .pp-checkout .pp-form__hint{ color:var(--pp-text-muted); font-size:12.5px; }
/* Inputs — 1px subtle border, focus orange glow */
.pp-checkout input[type=text], .pp-checkout input[type=email],
.pp-checkout input[type=tel], .pp-checkout input[type=url],
.pp-checkout input[type=number], .pp-checkout textarea,
.pp-checkout select, .pp-checkout .pp-coupon input{
  background:rgba(255,255,255,0.04); color:var(--pp-text);
  border:1px solid var(--pp-border); border-radius:10px;
  padding:11px 13px; font-size:14px;
}
.pp-checkout input::placeholder, .pp-checkout textarea::placeholder{
  color:rgba(255,255,255,0.35);
}
.pp-checkout input:focus, .pp-checkout textarea:focus,
.pp-checkout select:focus, .pp-checkout .pp-coupon input:focus{
  outline:none; border-color:var(--pp-brand);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--pp-brand) 25%, transparent);
  background:rgba(255,255,255,0.06);
}
/* Payment method cards on dark surface */
.pp-checkout .pp-pay__opt{
  background:rgba(255,255,255,0.04); border-color:var(--pp-border);
}
.pp-checkout .pp-pay__opt:hover{ background:rgba(255,255,255,0.07); border-color:rgba(255,255,255,0.18); }
.pp-checkout .pp-pay__opt:has(input[type=radio]:checked){
  background:color-mix(in srgb, var(--pp-brand) 12%, transparent);
  border-color:var(--pp-brand);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--pp-brand) 18%, transparent);
}
.pp-checkout .pp-pay__opt-label{ color:var(--pp-text); }
.pp-checkout .pp-pay__opt small{ color:var(--pp-text-muted); }
/* Trust row */
.pp-checkout .pp-trust-row{
  background:rgba(255,255,255,0.04); border-color:var(--pp-border);
  color:var(--pp-text); font-weight:500;
}
/* CTA — brand orange */
.pp-checkout #pp-checkout-submit{
  background:var(--pp-brand) !important; color:#fff !important; border:0 !important;
  box-shadow:0 4px 14px -4px color-mix(in srgb, var(--pp-brand) 55%, transparent);
  font-weight:600;
}
.pp-checkout #pp-checkout-submit:not(:disabled):hover{
  background:var(--pp-brand-hover) !important;
  box-shadow:0 8px 22px -6px color-mix(in srgb, var(--pp-brand) 70%, transparent);
}
.pp-checkout #pp-checkout-submit:focus-visible{
  box-shadow:0 0 0 3px color-mix(in srgb, var(--pp-brand) 40%, transparent), 0 4px 14px -4px color-mix(in srgb, var(--pp-brand) 50%, transparent);
}
/* Totals on dark */
.pp-checkout .pp-checkout__totals > div{ color:var(--pp-text-muted); font-size:14px; }
.pp-checkout .pp-checkout__totals > div strong{ color:var(--pp-text); }
.pp-checkout .pp-checkout__grand{ border-top-color:var(--pp-border); }
.pp-checkout .pp-checkout__grand strong{ color:var(--pp-brand) !important; }
.pp-checkout .pp-checkout__or{ color:var(--pp-text-muted); }
.pp-checkout .pp-checkout__or::before, .pp-checkout .pp-checkout__or::after{ background:var(--pp-border); }
.pp-checkout .pp-checkout__or span{ background:var(--pp-surface); }
.pp-checkout .pp-checkout__safe{ color:var(--pp-text-muted); border-top-color:var(--pp-border); }
.pp-checkout .pp-coupon{ background:rgba(255,255,255,0.03); border-color:var(--pp-border); }
.pp-checkout .pp-coupon > summary{ color:var(--pp-text); }
.pp-checkout .pp-checkout__tier{ background:rgba(245,158,11,0.10); border-color:rgba(245,158,11,0.30); color:#fbbf24; }
.pp-checkout .pp-checkout__tier.is-active{ background:rgba(16,185,129,0.10); border-color:rgba(16,185,129,0.30); color:#34d399; }
/* Progress bar — hidden by default; orange fill when shown */
.pp-progress{ margin-top:10px; }
.pp-progress[hidden]{ display:none !important; }
.pp-progress__bar{
  height:8px; border-radius:999px; overflow:hidden;
  background:rgba(255,255,255,0.08);
}
.pp-progress__bar > span{
  display:block; height:100%; border-radius:999px;
  background:linear-gradient(90deg, var(--pp-brand), var(--pp-brand-hover));
  transition:width .35s ease;
}
.pp-progress__label{ margin:6px 0 0; font-size:12.5px; color:var(--pp-text-muted); }
/* Trust section under summary */
.pp-trust{ margin-top:20px; padding-top:20px; border-top:1px dashed var(--pp-border); text-align:center; }
.pp-trust__title{ margin:0 0 12px; font-size:13px; font-weight:600; color:var(--pp-text); letter-spacing:.3px; }
.pp-trust__logos{ display:flex; flex-wrap:wrap; gap:10px; justify-content:center; align-items:center; }
.pp-trust__logos img{ height:28px; width:auto; opacity:.85; filter:grayscale(.1) brightness(1.05); }
.pp-trust__chip{
  padding:4px 10px; font-size:12px; font-weight:600;
  background:rgba(255,255,255,0.06); color:var(--pp-text);
  border:1px solid var(--pp-border); border-radius:999px;
}
.pp-trust__links{ margin:12px 0 0; font-size:12.5px; color:var(--pp-text-muted); }
.pp-trust__links a{ color:var(--pp-text-muted); text-decoration:underline; text-underline-offset:3px; }
.pp-trust__links a:hover{ color:var(--pp-brand); }
.pp-checkout__loading{ color:var(--pp-text-muted); font-size:13px; text-align:center; padding:18px; }
/* req asterisk — keep red but on dark */
.pp-checkout .req{ color:#f87171; }
/* Hide native disclosure caret */
.pp-checkout .pp-coupon > summary::-webkit-details-marker{ display:none; }
</style>
<script>
(function(){
  function bn(n){var d=['০','১','২','৩','৪','৫','৬','৭','৮','৯'];return String(n).replace(/\d/g,function(x){return d[+x];});}
  var KEY='pp_cart_v1';
  var AJAX = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
  var coupon = { code:'', amount:0, pct:0 };
  // Local tier fallback so checkout does not depend on main.js load order
  var TIERS_LOCAL = [
    { min: 50000, pct: 20 },
    { min: 20000, pct: 15 },
    { min: 10000, pct: 10 },
    { min: 5000,  pct: 5  }
  ];
  function localTier(sub){
    for (var i=0;i<TIERS_LOCAL.length;i++){
      if (sub >= TIERS_LOCAL[i].min){
        return { pct: TIERS_LOCAL[i].pct, amount: Math.round(sub * TIERS_LOCAL[i].pct / 100) };
      }
    }
    return { pct:0, amount:0 };
  }
  function getTier(sub){
    if (window.PPCart && typeof window.PPCart.tierDiscount === 'function'){
      return window.PPCart.tierDiscount(sub);
    }
    return localTier(sub);
  }
  function nextHint(sub){
    if (window.PPCart && typeof window.PPCart.nextTierHint === 'function'){
      return window.PPCart.nextTierHint(sub);
    }
    for (var i=TIERS_LOCAL.length-1;i>=0;i--){
      if (sub < TIERS_LOCAL[i].min){
        var left = TIERS_LOCAL[i].min - sub;
        return 'আরও ৳'+bn(left.toFixed(0))+' কিনলে '+bn(TIERS_LOCAL[i].pct)+'% অটো ডিসকাউন্ট!';
      }
    }
    return '';
  }
  function read(){ try{ return JSON.parse(localStorage.getItem(KEY)||'[]')||[]; } catch(e){ return []; } }
  function render(){
    var items=read(); var box=document.getElementById('pp-checkout-items');
    var btn=document.getElementById('pp-checkout-submit');
    var waBtn=document.getElementById('pp-checkout-wa');
    document.getElementById('pp-checkout-cart-json').value=JSON.stringify(items);
    if(!items.length){
      // v3.9.23 — empty cart → redirect to /shop/ (no empty-state UI on checkout)
      try {
        var __shop = <?php echo wp_json_encode( home_url( '/shop/' ) ); ?>;
        if (location.pathname !== new URL(__shop, location.origin).pathname){
          location.replace(__shop);
          return;
        }
      } catch(e) {}
      btn.disabled=true;
      if(waBtn){ waBtn.setAttribute('aria-disabled','true'); }
      return;
    }
    // Non-empty: re-show coupon collapsible + restore a11y state
    var __cp2=document.getElementById('pp-coupon');
    if(__cp2){
      __cp2.hidden=false;
      __cp2.removeAttribute('aria-hidden');
      var __sm2=document.getElementById('pp-coupon-summary');
      if(__sm2){
        __sm2.setAttribute('aria-expanded', __cp2.open ? 'true' : 'false');
        __sm2.removeAttribute('aria-disabled');
        __sm2.removeAttribute('tabindex');
        // v3.9.22 — focus the coupon summary only on the empty→filled transition,
        // and only if the user isn't already focused inside the form. Avoids stealing
        // focus on every re-render (storage events, polling), which would break typing.
        if (window.__ppCartWasEmpty){
          var ae = document.activeElement;
          var insideForm = ae && ae !== document.body && (ae.closest && ae.closest('.pp-checkout-form, .pp-checkout__items, #pp-checkout-submit'));
          if (!insideForm){
            try { __sm2.focus({preventScroll:false}); } catch(e){ try { __sm2.focus(); } catch(_){} }
          }
        }
      }
    }
    window.__ppCartWasEmpty = false;
    var html='', sub=0, count=0;
    items.forEach(function(it){
      var price=parseFloat(it.price)||0, qty=parseInt(it.qty,10)||1;
      sub+=price*qty; count+=qty;
      html += '<div class="pp-checkout__item">'
            +   '<div><strong>'+(it.name||'')+'</strong>'+(it.cat?'<small> · '+it.cat+'</small>':'')+'</div>'
            +   '<div>'+bn(qty)+' × ৳'+bn(price.toFixed(0))+' = <strong>৳'+bn((price*qty).toFixed(0))+'</strong></div>'
            + '</div>';
    });
    box.innerHTML=html;
    var tier = getTier(sub);
    var couponAmt = coupon.amount || 0;
    // Mirror server: pick the BIGGER of tier vs coupon (no stacking).
    var tierAmt   = tier.amount || 0;
    var tierWins  = tierAmt >= couponAmt;
    var useTier   = tierWins ? tierAmt : 0;
    var useCoupon = tierWins ? 0 : couponAmt;
    var total     = Math.max(0, sub - useTier - useCoupon);
    document.getElementById('pp-checkout-count').textContent=bn(count);
    document.getElementById('pp-checkout-sub').textContent=bn(sub.toFixed(0));
    document.getElementById('pp-checkout-total').textContent=bn(total.toFixed(0));
    var dr = document.getElementById('pp-checkout-disc-row');
    if (useTier > 0){
      dr.hidden=false;
      document.getElementById('pp-checkout-disc-pct').textContent=bn(tier.pct);
      document.getElementById('pp-checkout-disc').textContent=bn(useTier.toFixed(0));
    } else { dr.hidden=true; }
    var cr = document.getElementById('pp-checkout-coupon-row');
    if (useCoupon > 0){
      cr.hidden=false;
      document.getElementById('pp-checkout-coupon-code').textContent = coupon.code;
      document.getElementById('pp-checkout-coupon-amt').textContent  = bn(useCoupon.toFixed(0));
    } else { cr.hidden=true; }
    var savings = useTier + useCoupon;
    var sr = document.getElementById('pp-checkout-savings-row');
    if (sr){
      if (savings > 0){
        sr.hidden=false;
        document.getElementById('pp-checkout-savings').textContent = bn(savings.toFixed(0));
      } else { sr.hidden=true; }
    }
    // Only send coupon to server if it actually wins (mirrors server logic).
    document.getElementById('pp-co-code').value   = useCoupon > 0 ? (coupon.code || '') : '';
    document.getElementById('pp-co-amount').value = useCoupon > 0 ? useCoupon : 0;
    var th = document.getElementById('pp-checkout-tier');
    if (tier.pct > 0){
      // Already-applied tier → suggest the next one, if any, so customer sees room to save more.
      var upHint = nextHint(sub);
      th.hidden=false; th.className='pp-checkout__tier is-active';
      th.textContent = upHint
        ? (bn(tier.pct) + '% ডিসকাউন্ট অ্যাপ্লাই — ' + upHint)
        : ('সর্বোচ্চ টিয়ার ' + bn(tier.pct) + '% ডিসকাউন্ট অ্যাপ্লাই হয়েছে');
    } else {
      var hint = nextHint(sub);
      if (hint){ th.hidden=false; th.className='pp-checkout__tier'; th.textContent=hint; } else { th.hidden=true; }
    }
    // v3.9.23 — progress bar to next tier (hidden when no next tier or 0%)
    (function(){
      var pb = document.getElementById('pp-checkout-progress');
      var pf = document.getElementById('pp-checkout-progress-fill');
      var pl = document.getElementById('pp-checkout-progress-label');
      if (!pb || !pf || !pl) return;
      var nextMin = null, nextPct = 0;
      for (var i=0; i<TIERS_LOCAL.length; i++){
        if (sub < TIERS_LOCAL[i].min){ nextMin = TIERS_LOCAL[i].min; nextPct = TIERS_LOCAL[i].pct; break; }
      }
      if (!nextMin){ pb.hidden = true; return; }
      var prevMin = 0;
      for (var j=TIERS_LOCAL.length-1; j>=0; j--){
        if (sub >= TIERS_LOCAL[j].min){ prevMin = TIERS_LOCAL[j].min; break; }
      }
      var span = Math.max(1, nextMin - prevMin);
      var pct  = Math.max(0, Math.min(100, Math.round(((sub - prevMin) / span) * 100)));
      if (pct <= 0){ pb.hidden = true; return; }
      pb.hidden = false;
      pf.style.width = pct + '%';
      pl.textContent = 'আরও ৳' + bn((nextMin - sub).toFixed(0)) + ' কিনলে ' + bn(nextPct) + '% ডিসকাউন্ট';
    })();
    btn.disabled=false;
    if(waBtn){ waBtn.removeAttribute('aria-disabled'); }
    return sub;
  }
  render();
  window.addEventListener('storage', render);
  // v3.9.21 — sync aria-expanded with native <details> toggle
  (function(){
    var d = document.getElementById('pp-coupon');
    var s = document.getElementById('pp-coupon-summary');
    if (d && s){
      d.addEventListener('toggle', function(){
        s.setAttribute('aria-expanded', d.open ? 'true' : 'false');
      });
    }
  })();
  // Re-render after main.js (footer) loads, so PPCart-based logic also applies cleanly
  if (document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', render);
  }
  window.addEventListener('load', render);

  // Coupon apply
  var couponBtn = document.getElementById('pp-coupon-apply');
  var couponInp = document.getElementById('pp-coupon-input');
  var couponMsg = document.getElementById('pp-coupon-msg');
  function applyCoupon(){
    var code = (couponInp.value || '').trim().toUpperCase();
    if (!code){ couponMsg.hidden=false; couponMsg.className='pp-coupon__msg pp-text-error'; couponMsg.textContent='কুপন কোড দিন।'; return; }
    var items = read(); var sub = 0;
    items.forEach(function(it){ sub += (parseFloat(it.price)||0) * (parseInt(it.qty,10)||1); });
    couponBtn.disabled = true; couponBtn.textContent = '...';
    var fd = new FormData();
    fd.append('action','prolex_validate_coupon');
    fd.append('code',code);
    fd.append('subtotal',sub);
    fetch(AJAX,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){
      couponBtn.disabled=false; couponBtn.textContent='অ্যাপ্লাই';
      couponMsg.hidden=false;
      if (d && d.ok){
        coupon = { code: d.code, amount: parseFloat(d.amount)||0, pct: parseInt(d.pct,10)||0 };
        couponMsg.className='pp-coupon__msg pp-text-success';
        couponMsg.textContent = d.msg || ('কুপন অ্যাপ্লাই হয়েছে।');
      } else {
        coupon = { code:'', amount:0, pct:0 };
        couponMsg.className='pp-coupon__msg pp-text-error';
        couponMsg.textContent = (d && d.msg) || 'কুপন অ্যাপ্লাই করা যায়নি।';
      }
      render();
    }).catch(function(){
      couponBtn.disabled=false; couponBtn.textContent='অ্যাপ্লাই';
      couponMsg.hidden=false; couponMsg.className='pp-coupon__msg pp-text-error';
      couponMsg.textContent='নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।';
    });
  }
  couponBtn.addEventListener('click', applyCoupon);
  couponInp.addEventListener('keydown', function(e){ if (e.key === 'Enter'){ e.preventDefault(); applyCoupon(); } });

  // WhatsApp order builder
  var waBtn=document.getElementById('pp-checkout-wa');
  if(waBtn){
    waBtn.addEventListener('click', function(e){
      e.preventDefault();
      var items=read();
      if(!items.length){ alert('কার্ট খালি — আগে পণ্য যোগ করুন।'); return; }
      var f=document.getElementById('pp-checkout-form');
      var fv = function(n){ var el=f.elements[n]; return (el && typeof el.value === 'string') ? el.value.trim() : ''; };
      var name   = fv('name');
      var phone  = fv('phone');
      var email  = fv('email');
      var addr   = '';
      var note   = fv('note');
      var method = (f.querySelector('input[name="method"]:checked')||{}).value || '';
      var siteUrl= fv('site_url');
      var wpUser = fv('wp_user');
      var cpUser = fv('cp_user');
      var sub=0, lines=[];
      items.forEach(function(it,i){
        var price=parseFloat(it.price)||0, qty=parseInt(it.qty,10)||1;
        sub+=price*qty;
        lines.push((i+1)+'. '+(it.name||'')+' × '+qty+' = ৳'+(price*qty).toFixed(0));
      });
      var tier = getTier(sub);
      var couponAmt = coupon.amount || 0;
      var tierAmt   = tier.amount || 0;
      var tierWins  = tierAmt >= couponAmt;
      var useTier   = tierWins ? tierAmt : 0;
      var useCoupon = tierWins ? 0 : couponAmt;
      var total     = Math.max(0, sub - useTier - useCoupon);
      var msg='*নতুন অর্ডার (Website Cart)*\n\n'
            + (name?'👤 নাম: '+name+'\n':'')
            + (phone?'📞 ফোন: '+phone+'\n':'')
            + (email?'✉️ ইমেইল: '+email+'\n':'')
            + (addr?'🏠 ঠিকানা: '+addr+'\n':'')
            + (method?'💳 পেমেন্ট: '+method+'\n':'')
            + (siteUrl?'🌐 সাইট: '+siteUrl+'\n':'')
            + (wpUser?'🔑 WP-Admin: '+wpUser+'\n':'')
            + (cpUser?'🗄 cPanel/FTP: '+cpUser+'\n':'')
            + '\n*পণ্য:*\n'+lines.join('\n')
            + '\n\nসাবটোটাল: ৳'+sub.toFixed(0)
            + (useTier>0 ? '\nঅটো ডিসকাউন্ট ('+tier.pct+'%): -৳'+useTier.toFixed(0) : '')
            + (useCoupon>0 ? '\nকুপন ('+coupon.code+'): -৳'+useCoupon.toFixed(0) : '')
            + '\n*সর্বমোট: ৳'+total.toFixed(0)+'*'
            + (note?'\n\n📝 নোট: '+note:'');
      var wa=waBtn.getAttribute('data-wa')||'';
      var url='https://wa.me/'+wa+'?text='+encodeURIComponent(msg);
      window.open(url,'_blank','noopener');
    });
  }
})();
</script>
