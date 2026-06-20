<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="profile" href="https://gmpg.org/xfn/11">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'Skip to content', 'prolex' ); ?></a>

<?php
$phone        = get_theme_mod( 'prolex_header_phone', '+880 1919-052411' );
$mast_name    = get_theme_mod( 'prolex_header_presence_name',  'জয়নাল আবদীন' );
$mast_role    = get_theme_mod( 'prolex_header_presence_role',  'প্রতিষ্ঠাতা · Themes Plugin' );
$mast_status  = get_theme_mod( 'prolex_header_presence_status','এখন অনলাইন · উত্তর ~১ মিনিট' );
$mast_avatar  = get_theme_mod( 'prolex_header_presence_avatar', '' ); // optional URL
$mast_estd    = get_theme_mod( 'prolex_header_estd', 'এস্ট. ২০১৯ · নালিতাবাড়ী → ঢাকা' );
$mast_ticker  = get_theme_mod( 'prolex_header_ticker',
    '১২,৪০০+ লাইসেন্স ডেলিভার্ড  ✦  অরিজিনাল GPL ভেন্ডর-সোর্সড  ✦  হাতে-ইনস্টল ৭২ ঘ. গ্যারান্টি  ✦  চ্যালেঞ্জ পুরষ্কার ৳৯৯,৯৯.৯৯  ✦  বাংলায় সাপোর্ট, ২৪×৭ WhatsApp' );
try { $mast_tz = new DateTimeZone('Asia/Dhaka'); } catch ( Exception $e ) { $mast_tz = null; }
$mast_time = $mast_tz ? wp_date( 'g:i a', null, $mast_tz ) : '';
$mast_day  = $mast_tz ? wp_date( 'l, j M', null, $mast_tz ) : '';
$mast_initials = function_exists( 'mb_substr' ) ? mb_substr( trim( $mast_name ), 0, 1, 'UTF-8' ) : substr( trim( $mast_name ), 0, 1 );
?>
<aside class="epbd-mast" aria-label="Themes Plugin masthead strip">
    <div class="epbd-mast__paper">
        <div class="epbd-mast__row">

            <div class="epbd-mast__stamp" aria-hidden="true">
                <svg viewBox="0 0 80 80" class="epbd-mast__stamp-svg">
                    <defs>
                        <path id="epbd-mast-ring" d="M40,40 m-30,0 a30,30 0 1,1 60,0 a30,30 0 1,1 -60,0" />
                    </defs>
                    <circle cx="40" cy="40" r="34" class="epbd-mast__stamp-ring" />
                    <circle cx="40" cy="40" r="29" class="epbd-mast__stamp-ring epbd-mast__stamp-ring--thin" />
                    <text class="epbd-mast__stamp-text">
                        <textPath href="#epbd-mast-ring" startOffset="0">
                            VERIFIED · DHAKA · ORIGINAL · LICENSE ·
                        </textPath>
                    </text>
                    <text x="40" y="38" text-anchor="middle" class="epbd-mast__stamp-mono">TP</text>
                    <text x="40" y="52" text-anchor="middle" class="epbd-mast__stamp-year">2019</text>
                </svg>
            </div>

            <div class="epbd-mast__live" aria-label="Live status">
                <span class="epbd-mast__pulse" aria-hidden="true"></span>
                <span class="epbd-mast__live-label">লাইভ</span>
                <span class="epbd-mast__sep">·</span>
                <span class="epbd-mast__live-place">ঢাকা <?php echo esc_html( $mast_time ); ?></span>
                <span class="epbd-mast__sep epbd-mast__sep--mobile-hide">·</span>
                <span class="epbd-mast__live-day epbd-mast__sep--mobile-hide"><?php echo esc_html( $mast_day ); ?></span>
                <span class="epbd-mast__sep epbd-mast__sep--mobile-hide">·</span>
                <span class="epbd-mast__live-estd epbd-mast__sep--mobile-hide"><?php echo esc_html( $mast_estd ); ?></span>
            </div>

            <a class="epbd-mast__presence" href="<?php echo esc_url( get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' ) ); ?>" target="_blank" rel="noopener">
                <span class="epbd-mast__avatar" aria-hidden="true">
                    <?php if ( $mast_avatar ) : ?>
                        <img src="<?php echo esc_url( $mast_avatar ); ?>" alt="" width="34" height="34" loading="lazy" decoding="async" />
                    <?php else : ?>
                        <span class="epbd-mast__avatar-letter"><?php echo esc_html( $mast_initials ); ?></span>
                    <?php endif; ?>
                    <span class="epbd-mast__avatar-dot" aria-hidden="true"></span>
                </span>
                <span class="epbd-mast__presence-text">
                    <span class="epbd-mast__presence-name"><?php echo esc_html( $mast_name ); ?> <em><?php echo esc_html( $mast_role ); ?></em></span>
                    <span class="epbd-mast__presence-status"><?php echo esc_html( $mast_status ); ?></span>
                </span>
                <span class="epbd-mast__presence-arrow" aria-hidden="true">→</span>
            </a>
        </div>

        <div class="epbd-mast__ticker" aria-hidden="true">
            <div class="epbd-mast__ticker-track">
                <span><?php echo esc_html( $mast_ticker ); ?></span>
                <span><?php echo esc_html( $mast_ticker ); ?></span>
            </div>
        </div>

        <svg class="epbd-mast__tear" viewBox="0 0 1440 12" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,0 L1440,0 L1440,4 Q1410,12 1380,4 T1320,4 T1260,4 T1200,4 T1140,4 T1080,4 T1020,4 T960,4 T900,4 T840,4 T780,4 T720,4 T660,4 T600,4 T540,4 T480,4 T420,4 T360,4 T300,4 T240,4 T180,4 T120,4 T60,4 T0,4 Z" />
        </svg>
    </div>
</aside>

<style>
.epbd-mast{position:relative;z-index:30;font-family:"Hind Siliguri","Noto Sans Bengali",ui-sans-serif,system-ui,sans-serif}
.epbd-mast__paper{position:relative;background:
    radial-gradient(120% 60% at 20% 0%, rgba(201,168,76,.10), transparent 60%),
    radial-gradient(140% 80% at 100% 100%, rgba(120,30,30,.10), transparent 55%),
    linear-gradient(180deg,#f7f1e3 0%,#f1e9d3 100%);
    color:#1b140d;
    border-bottom:1px solid rgba(0,0,0,.08);
    box-shadow:0 1px 0 rgba(255,255,255,.6) inset, 0 10px 18px -16px rgba(0,0,0,.35)}
.epbd-mast__paper::before{content:"";position:absolute;inset:0;background-image:
    repeating-linear-gradient(45deg, rgba(120,80,20,.04) 0 2px, transparent 2px 6px);
    pointer-events:none;mix-blend-mode:multiply}
.epbd-mast__row{position:relative;max-width:1280px;margin:0 auto;padding:10px 20px 8px;display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:18px;min-height:60px}

/* rotating stamp */
.epbd-mast__stamp{width:60px;height:60px;flex-shrink:0;transform:rotate(-8deg);filter:drop-shadow(0 1px 0 rgba(0,0,0,.15))}
.epbd-mast__stamp-svg{width:100%;height:100%;color:#7a1d1d;animation:epbdMastSpin 28s linear infinite;transform-origin:50% 50%}
.epbd-mast__stamp-ring{fill:none;stroke:currentColor;stroke-width:1.6;opacity:.85}
.epbd-mast__stamp-ring--thin{stroke-width:.8;opacity:.55}
.epbd-mast__stamp-text{font:700 7.4px/1 ui-monospace,SFMono-Regular,"JetBrains Mono",Menlo,Consolas,monospace;letter-spacing:.18em;fill:currentColor}
.epbd-mast__stamp-mono{font:800 13px/1 ui-monospace,SFMono-Regular,"JetBrains Mono",Menlo,Consolas,monospace;letter-spacing:.06em;fill:currentColor}
.epbd-mast__stamp-year{font:600 7.5px/1 ui-monospace,SFMono-Regular,"JetBrains Mono",Menlo,Consolas,monospace;letter-spacing:.22em;fill:currentColor;opacity:.85}
@keyframes epbdMastSpin{to{transform:rotate(360deg)}}

/* live block */
.epbd-mast__live{display:flex;align-items:center;gap:10px;font-size:13px;color:#3b2e1f;letter-spacing:.01em;justify-content:center;flex-wrap:wrap}
.epbd-mast__pulse{width:9px;height:9px;border-radius:50%;background:#16a34a;box-shadow:0 0 0 0 rgba(22,163,74,.6);animation:epbdMastPulse 1.8s ease-out infinite}
@keyframes epbdMastPulse{70%{box-shadow:0 0 0 10px rgba(22,163,74,0)}100%{box-shadow:0 0 0 0 rgba(22,163,74,0)}}
.epbd-mast__live-label{font-weight:700;color:#16a34a;text-transform:uppercase;letter-spacing:.18em;font-size:11px}
.epbd-mast__live-place{font-variant-numeric:tabular-nums;font-weight:600}
.epbd-mast__live-day{opacity:.75}
.epbd-mast__live-estd{opacity:.75;font-style:italic}
.epbd-mast__sep{opacity:.4}

/* presence pill */
.epbd-mast__presence{display:inline-flex;align-items:center;gap:10px;padding:6px 14px 6px 6px;background:#fffbf0;border:1px solid rgba(122,29,29,.18);border-radius:999px;text-decoration:none;color:#1b140d;transition:transform .18s ease, box-shadow .18s ease, border-color .18s ease;box-shadow:0 1px 0 rgba(255,255,255,.9) inset, 0 6px 18px -10px rgba(122,29,29,.45)}
.epbd-mast__presence:hover{transform:translateY(-1px);border-color:rgba(122,29,29,.45);box-shadow:0 1px 0 rgba(255,255,255,.9) inset, 0 12px 22px -10px rgba(122,29,29,.6)}
.epbd-mast__avatar{position:relative;width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#7a1d1d,#c9a84c);color:#fffbf0;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;overflow:hidden;flex-shrink:0;box-shadow:0 0 0 2px #fffbf0, 0 0 0 3px rgba(122,29,29,.35)}
.epbd-mast__avatar img{width:100%;height:100%;object-fit:cover;display:block}
.epbd-mast__avatar-dot{position:absolute;right:-1px;bottom:-1px;width:11px;height:11px;border-radius:50%;background:#16a34a;border:2px solid #fffbf0}
.epbd-mast__presence-text{display:flex;flex-direction:column;line-height:1.15}
.epbd-mast__presence-name{font-size:13px;font-weight:700}
.epbd-mast__presence-name em{font-style:normal;font-weight:500;opacity:.6;font-size:11.5px;margin-left:4px}
.epbd-mast__presence-status{font-size:11.5px;color:#16a34a;font-weight:600;display:flex;align-items:center;gap:6px}
.epbd-mast__presence-arrow{margin-left:2px;color:#7a1d1d;font-weight:700;transition:transform .2s ease}
.epbd-mast__presence:hover .epbd-mast__presence-arrow{transform:translateX(3px)}

/* ticker */
.epbd-mast__ticker{position:relative;overflow:hidden;border-top:1px dashed rgba(122,29,29,.25);background:linear-gradient(180deg,rgba(0,0,0,.02),transparent)}
.epbd-mast__ticker::before,.epbd-mast__ticker::after{content:"";position:absolute;top:0;bottom:0;width:60px;z-index:2;pointer-events:none}
.epbd-mast__ticker::before{left:0;background:linear-gradient(90deg,#f3ecd8,transparent)}
.epbd-mast__ticker::after{right:0;background:linear-gradient(270deg,#f3ecd8,transparent)}
.epbd-mast__ticker-track{display:flex;gap:48px;white-space:nowrap;padding:6px 0;animation:epbdMastMarquee 38s linear infinite;font-size:12px;letter-spacing:.04em;color:#5a3b14;font-weight:600}
.epbd-mast__ticker-track span{padding:0 8px}
@keyframes epbdMastMarquee{from{transform:translateX(0)}to{transform:translateX(-50%)}}
.epbd-mast:hover .epbd-mast__ticker-track{animation-play-state:paused}

/* torn-paper bottom edge */
.epbd-mast__tear{display:block;width:100%;height:10px;color:#f1e9d3;fill:currentColor;margin-bottom:-1px}

/* mobile */
@media (max-width:760px){
    .epbd-mast__row{grid-template-columns:auto 1fr;grid-template-areas:"stamp live" "presence presence";gap:8px 10px;padding:10px 14px}
    .epbd-mast__stamp{grid-area:stamp;width:44px;height:44px}
    .epbd-mast__live{grid-area:live;justify-content:flex-end;font-size:12px;gap:6px}
    .epbd-mast__presence{grid-area:presence;justify-self:stretch;width:100%;padding:5px 12px 5px 5px;gap:8px}
    .epbd-mast__sep--mobile-hide,.epbd-mast__live-day,.epbd-mast__live-estd{display:none}
    .epbd-mast__avatar{width:32px;height:32px;font-size:14px}
    .epbd-mast__presence-text{display:flex;min-width:0;flex:1}
    .epbd-mast__presence-name{font-size:12.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .epbd-mast__presence-name em{display:none}
    .epbd-mast__presence-status{font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .epbd-mast__presence-arrow{display:inline-block;margin-left:auto;flex-shrink:0}
    .epbd-mast__ticker-track{font-size:11px;gap:32px;animation-duration:30s}
}
@media (prefers-reduced-motion: reduce){
    .epbd-mast__stamp-svg,.epbd-mast__pulse,.epbd-mast__ticker-track{animation:none}
}
</style>

<header id="masthead" class="site-header pp-header">
    <div class="container pp-header__inner">
        <div class="site-branding pp-header__brand">
            <?php if ( has_custom_logo() ) : the_custom_logo(); else : ?>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-title-link pp-brand-link" rel="home">
                    <?php if ( function_exists( 'prolex_brand_logo' ) ) : ?>
                        <img src="<?php echo esc_url( prolex_brand_logo() ); ?>"
                             alt="<?php echo esc_attr( function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' ) ); ?>"
                             class="pp-brand-logo"
                             width="44" height="44"
                             decoding="async">
                    <?php endif; ?>
                    <span class="site-title screen-reader-text"><?php echo esc_html( function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' ) ); ?></span>
                </a>
            <?php endif; ?>
        </div>

        <div class="pp-header__actions">
            <?php
            $pp_account_url = function_exists( 'prolex_account_url' ) ? prolex_account_url() : home_url( '/account/' );
            $pp_is_in       = is_user_logged_in();
            ?>
            <a href="<?php echo esc_url( $pp_account_url ); ?>" class="pp-iconbtn pp-accountbtn" aria-label="<?php echo $pp_is_in ? esc_attr__( 'My Account', 'prolex' ) : esc_attr__( 'Login / Register', 'prolex' ); ?>" title="<?php echo $pp_is_in ? esc_attr__( 'My Account', 'prolex' ) : esc_attr__( 'Login / Register', 'prolex' ); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <?php if ( $pp_is_in ) : ?><span class="pp-accountbtn__dot" aria-hidden="true"></span><?php endif; ?>
            </a>
            <a href="<?php echo esc_url( home_url( '/cart/' ) ); ?>" class="pp-iconbtn pp-cartbtn" aria-label="<?php esc_attr_e( 'Cart', 'prolex' ); ?>" title="<?php esc_attr_e( 'Cart', 'prolex' ); ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h2l.4 2M7 13h10l4-8H5.4"/><circle cx="9" cy="21" r="1.5"/><circle cx="18" cy="21" r="1.5"/></svg>
                <span class="pp-cartbtn__badge" data-cart-count hidden>0</span>
            </a>
            <?php
            $wa = get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' );
            ?>
            <a href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener" class="pp-cta">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.5 3.5A11 11 0 0 0 3.6 17.3L2 22l4.8-1.5A11 11 0 1 0 20.5 3.5zM12 20a8 8 0 0 1-4.1-1.1l-.3-.2-2.9.9.9-2.8-.2-.3A8 8 0 1 1 12 20zm4.4-5.6c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1-.2.2-.6.7-.7.9-.1.1-.3.2-.5 0-.7-.3-1.4-.6-2-1.4-.5-.6-.9-1.3-1-1.5-.1-.2 0-.4.1-.5l.4-.4c.1-.1.2-.3.3-.4.1-.2 0-.3 0-.4l-.6-1.5c-.2-.4-.3-.4-.5-.4h-.4c-.1 0-.4 0-.6.3-.2.2-.8.8-.8 1.9 0 1.1.8 2.2.9 2.4.1.2 1.6 2.4 3.8 3.3 1.3.6 1.9.6 2.5.5.4-.1 1.3-.5 1.5-1.1.2-.6.2-1 .1-1.1z"/></svg>
                <span><?php esc_html_e( 'WhatsApp অর্ডার', 'prolex' ); ?></span>
            </a>
            <button class="menu-toggle pp-burger" aria-controls="primary-menu" aria-expanded="false">
                <span class="sr-only"><?php esc_html_e( 'Menu', 'prolex' ); ?></span>
                <span class="bar"></span><span class="bar"></span><span class="bar"></span>
            </button>
        </div>
    </div>

    <nav id="site-nav" class="main-navigation pp-header__nav" aria-label="<?php esc_attr_e( 'Primary', 'prolex' ); ?>">
        <div class="container">
            <?php
            wp_nav_menu( array(
                'theme_location' => 'primary',
                'menu_id'        => 'primary-menu',
                'container'      => false,
                'fallback_cb'    => 'prolex_default_menu',
                'depth'          => 2,
            ) );
            ?>

        </div>
    </nav>
</header>

<main id="content" class="site-content">
