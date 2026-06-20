<?php
/**
 * Premium Marketplace Header (v1.7.54)
 * ─────────────────────────────────────────────────────────────────────
 * Full rebuild per spec — replaces the retired Floating Glass header.
 * Structure (top → bottom):
 *
 *   1. Trust Bar (36px, non-sticky)            — opt-in via Customizer
 *   2. Vintage Masthead strip                  — opt-in (existing toggle)
 *   3. Founder Presence card + Marquee Ticker  — opt-in
 *   4. Main Header (logo / search / actions)   — sticky shrink on scroll
 *   5. Mobile second-row search                — md only
 *   6. Off-canvas drawer + Mini-cart drawer
 *
 * Everything dynamic via theme_mods (see inc/epbd-premium-header.php).
 * No hardcoded labels, URLs or colors.
 *
 * @package prolex-child
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$S       = epbd_ph_settings();
$nav     = epbd_ph_nav_items();
$badges  = epbd_ph_lines( $S['badges'] );
$brand_n = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
$brand_l = function_exists( 'prolex_brand_logo' ) ? prolex_brand_logo() : '';
$account = function_exists( 'prolex_account_url' ) ? prolex_account_url() : home_url( '/account/' );
$is_in   = is_user_logged_in();
$account_label = $is_in
	? get_theme_mod( 'prolex_header_account_label', __( 'আমার অ্যাকাউন্ট', 'prolex-child' ) )
	: get_theme_mod( 'prolex_header_login_label', __( 'লগইন', 'prolex-child' ) );
$wa_url   = get_theme_mod( 'prolex_whatsapp', 'https://wa.me/8801919052411' );
$wa_label = get_theme_mod( 'prolex_header_whatsapp_label', __( 'হোয়াটসঅ্যাপ', 'prolex-child' ) );
$cart_url = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );

/* Trust bar split */
$tb_d = array_filter( array_map( 'trim', explode( '|', $S['trust_desktop'] ) ) );
$tb_m = array_filter( array_map( 'trim', explode( '|', $S['trust_mobile'] ) ) );

/* Presence (v1.7.51+) */
$presence_st = function_exists( 'prolex_child_compute_presence_state' )
	? prolex_child_compute_presence_state()
	: array( 'state' => 'ONLINE', 'online' => true, 'label' => '' );
$founder_name   = get_theme_mod( 'prolex_header_presence_name',  'জয়নাল আবদীন' );
$founder_role   = get_theme_mod( 'prolex_header_presence_role',  'প্রতিষ্ঠাতা · Themes Plugin' );
$founder_avatar = get_theme_mod( 'prolex_header_presence_avatar', '' );
$show_presence  = (int) get_theme_mod( 'prolex_header_presence_enable', 1 );

/* Marquee ticker (existing setting) */
$ticker_text = get_theme_mod( 'prolex_header_ticker',
	'Original License Activation  ✦  Vendor-Authentic, কোনো Nulled নয়  ✦  বাংলায় সাপোর্ট সকাল ৮টা–রাত ১০টা  ✦  ৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড' );
$show_ticker = (int) get_theme_mod( 'epbd_clean_show_ticker', 0 );

/* Vintage masthead (existing opt-in) */
$show_mast = (int) get_theme_mod( 'epbd_clean_show_masthead', 0 );
?>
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
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'মূল কনটেন্টে যান', 'prolex-child' ); ?></a>

<?php /* Marketplace Header v3 takeover (v1.7.75) */ if ( function_exists( 'epbd_mh3_enabled' ) && epbd_mh3_enabled() ) { epbd_mh3_render(); return; } ?>

<?php if ( $S['trust_enable'] && ( $tb_d || $tb_m ) ) : ?>
<div class="epbd-ph-trust" role="region" aria-label="<?php esc_attr_e( 'Trust signals', 'prolex-child' ); ?>">
	<div class="epbd-ph-trust__inner">
		<div class="epbd-ph-trust__list epbd-ph-trust__list--d">
			<?php foreach ( $tb_d as $t ) : ?><span class="epbd-ph-trust__item"><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
		</div>
		<div class="epbd-ph-trust__list epbd-ph-trust__list--m">
			<?php foreach ( $tb_m as $t ) : ?><span class="epbd-ph-trust__item"><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
		</div>
	</div>
</div>
<?php endif; ?>

<?php if ( $show_mast ) : /* Vintage masthead strip — retained opt-in (existing module renders nothing if off) */ ?>
<div class="epbd-ph-masthead-slot" aria-hidden="true">
	<?php do_action( 'epbd_render_vintage_masthead' ); ?>
</div>
<?php endif; ?>

<?php if ( $show_presence || $show_ticker ) : ?>
<div class="epbd-ph-sub">
	<div class="epbd-ph-sub__inner">
		<?php if ( $show_presence ) : ?>
		<div class="epbd-ph-presence" data-state="<?php echo esc_attr( $presence_st['state'] ); ?>">
			<?php if ( $founder_avatar ) : ?>
				<img class="epbd-ph-presence__avatar" src="<?php echo esc_url( $founder_avatar ); ?>" alt="<?php echo esc_attr( $founder_name ); ?>" width="34" height="34" loading="lazy" decoding="async">
			<?php else : ?>
				<span class="epbd-ph-presence__avatar epbd-ph-presence__avatar--initial" aria-hidden="true"><?php echo esc_html( mb_substr( $founder_name, 0, 1 ) ); ?></span>
			<?php endif; ?>
			<span class="epbd-ph-presence__dot" aria-hidden="true"></span>
			<span class="epbd-ph-presence__name"><?php echo esc_html( $founder_name ); ?> <small><?php echo esc_html( $founder_role ); ?></small></span>
			<span class="epbd-ph-presence__status epbd-presence-status" data-epbd-presence data-state="<?php echo esc_attr( $presence_st['state'] ); ?>"><?php echo esc_html( $presence_st['label'] ); ?></span>
		</div>
		<?php endif; ?>
		<?php if ( $show_ticker && $ticker_text ) : ?>
		<div class="epbd-ph-ticker" aria-label="<?php esc_attr_e( 'Announcements', 'prolex-child' ); ?>">
			<div class="epbd-ph-ticker__track"><span><?php echo esc_html( $ticker_text ); ?></span><span aria-hidden="true"><?php echo esc_html( $ticker_text ); ?></span></div>
		</div>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<header class="epbd-ph" data-epbd-ph<?php if ( $S['sticky_shrink'] ) : ?> data-shrink="1"<?php endif; ?>>
	<div class="epbd-ph__bar">
		<button type="button" class="epbd-ph__burger" aria-controls="epbd-ph-drawer" aria-expanded="false" data-epbd-ph-burger aria-label="<?php esc_attr_e( 'মেনু খুলুন', 'prolex-child' ); ?>">
			<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
		</button>

		<a class="epbd-ph__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( $brand_n ); ?>">
			<?php if ( $brand_l ) : ?>
				<img class="epbd-ph__logo" src="<?php echo esc_url( $brand_l ); ?>" alt="<?php echo esc_attr( $brand_n ); ?>" width="44" height="44" decoding="async" fetchpriority="high">
			<?php else : ?>
				<span class="epbd-ph__logo epbd-ph__logo--mark" aria-hidden="true"><?php echo esc_html( mb_substr( $brand_n, 0, 1 ) ); ?></span>
			<?php endif; ?>
			<span class="epbd-ph__brand-text">
				<span class="epbd-ph__brand-name"><?php echo esc_html( $brand_n ); ?></span>
				<?php if ( $S['tagline'] ) : ?><span class="epbd-ph__brand-tag"><?php echo esc_html( $S['tagline'] ); ?></span><?php endif; ?>
			</span>
		</a>

		<?php if ( $S['search_enable'] ) : ?>
		<div class="epbd-ph__search" role="search">
			<form class="epbd-ph__search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" autocomplete="off">
				<svg class="epbd-ph__search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
				<input type="search" name="s" class="epbd-ph__search-input" placeholder="<?php echo esc_attr( $S['search_ph'] ); ?>" aria-label="<?php esc_attr_e( 'অনুসন্ধান', 'prolex-child' ); ?>" autocomplete="off" data-epbd-ph-search>
				<input type="hidden" name="post_type" value="product">
				<button type="submit" class="epbd-ph__search-go" aria-label="<?php esc_attr_e( 'অনুসন্ধান করুন', 'prolex-child' ); ?>"><kbd>↵</kbd></button>
			</form>
			<div class="epbd-ph__search-pop" data-epbd-ph-pop role="listbox" aria-label="<?php esc_attr_e( 'অনুসন্ধান ফলাফল', 'prolex-child' ); ?>" hidden></div>
		</div>
		<?php endif; ?>

		<nav class="epbd-ph__nav" aria-label="<?php esc_attr_e( 'প্রধান মেনু', 'prolex-child' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array(
					'theme_location' => 'primary',
					'container'      => false,
					'depth'          => 2,
					'menu_class'     => 'epbd-ph__nav-list',
				) );
			} else {
				echo '<ul class="epbd-ph__nav-list">';
				foreach ( $nav as $n ) {
					echo '<li><a href="' . esc_url( $n['url'] ) . '">' . esc_html( $n['label'] ) . '</a></li>';
				}
				echo '</ul>';
			}
			?>
		</nav>

		<div class="epbd-ph__actions">
			<a class="epbd-ph__wa" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $wa_label ); ?>" title="<?php echo esc_attr( $wa_label ); ?>">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.5 3.5A11.78 11.78 0 0 0 12 0C5.4 0 .1 5.3.1 11.9c0 2.1.6 4.2 1.6 6L0 24l6.3-1.7a11.8 11.8 0 0 0 5.7 1.5h.1c6.6 0 11.9-5.3 11.9-11.9 0-3.2-1.3-6.2-3.5-8.4zM12 21.8h-.1a9.8 9.8 0 0 1-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4a9.8 9.8 0 0 1-1.5-5.3c0-5.4 4.4-9.9 9.9-9.9 2.6 0 5.1 1 7 2.9 1.9 1.9 2.9 4.4 2.9 7-.1 5.4-4.5 9.9-9.9 9.9zm5.4-7.4c-.3-.1-1.8-.9-2-1s-.5-.2-.7.1c-.2.3-.8 1-1 1.2-.2.2-.4.2-.7.1s-1.3-.5-2.5-1.5c-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6.1-.1.3-.4.4-.5.1-.2.2-.3.3-.5 0-.2 0-.4-.1-.5-.1-.1-.7-1.7-.9-2.3-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.1 3c.1.2 2 3 4.8 4.2.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.3-.6-.4z"/></svg>
				<span class="epbd-ph__wa-label"><?php echo esc_html( $wa_label ); ?></span>
			</a>
			<a class="epbd-ph__account" href="<?php echo esc_url( $account ); ?>" aria-label="<?php echo esc_attr( $account_label ); ?>">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
				<span class="epbd-ph__account-label"><?php echo esc_html( $account_label ); ?></span>
			</a>
			<button type="button" class="epbd-ph__cart" data-epbd-ph-cart aria-label="<?php echo esc_attr( __( 'কার্ট দেখুন', 'prolex-child' ) ); ?>" aria-controls="epbd-ph-mc" aria-expanded="false">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
				<?php echo epbd_ph_cart_count_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>

	<?php if ( $S['search_enable'] ) : ?>
	<div class="epbd-ph__bar-mobile" role="search">
		<form class="epbd-ph__search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" autocomplete="off">
			<svg class="epbd-ph__search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
			<input type="search" name="s" class="epbd-ph__search-input" placeholder="<?php echo esc_attr( $S['search_ph'] ); ?>" aria-label="<?php esc_attr_e( 'অনুসন্ধান', 'prolex-child' ); ?>" autocomplete="off" data-epbd-ph-search>
			<input type="hidden" name="post_type" value="product">
		</form>
		<div class="epbd-ph__search-pop" data-epbd-ph-pop hidden></div>
	</div>
	<?php endif; ?>

	<?php if ( $S['badges_enable'] && $badges ) : ?>
	<div class="epbd-ph__badges" aria-label="<?php esc_attr_e( 'Trust badges', 'prolex-child' ); ?>">
		<?php foreach ( $badges as $b ) : ?><span class="epbd-ph__badge"><?php echo esc_html( $b ); ?></span><?php endforeach; ?>
	</div>
	<?php endif; ?>
</header>

<!-- Off-canvas mobile drawer -->
<div class="epbd-ph-drawer" id="epbd-ph-drawer" data-epbd-ph-drawer hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'প্রধান মেনু', 'prolex-child' ); ?>">
	<div class="epbd-ph-drawer__panel">
		<div class="epbd-ph-drawer__head">
			<span class="epbd-ph-drawer__title"><?php echo esc_html( $brand_n ); ?></span>
			<button type="button" class="epbd-ph-drawer__close" data-epbd-ph-close aria-label="<?php esc_attr_e( 'বন্ধ করুন', 'prolex-child' ); ?>">✕</button>
		</div>
		<nav class="epbd-ph-drawer__nav" aria-label="<?php esc_attr_e( 'মোবাইল মেনু', 'prolex-child' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'depth' => 2, 'menu_class' => 'epbd-ph-drawer__list' ) );
			} else {
				echo '<ul class="epbd-ph-drawer__list">';
				foreach ( $nav as $n ) { echo '<li><a href="' . esc_url( $n['url'] ) . '">' . esc_html( $n['label'] ) . '</a></li>'; }
				echo '</ul>';
			}
			?>
			<ul class="epbd-ph-drawer__list epbd-ph-drawer__list--util">
				<li><a href="<?php echo esc_url( $account ); ?>"><?php echo esc_html( $account_label ); ?></a></li>
				<li><a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $wa_label ); ?> →</a></li>
				<li><a href="<?php echo esc_url( $cart_url ); ?>"><?php esc_html_e( 'কার্ট দেখুন', 'prolex-child' ); ?></a></li>
			</ul>
		</nav>
	</div>
	<button type="button" class="epbd-ph-drawer__scrim" data-epbd-ph-close aria-label="<?php esc_attr_e( 'বন্ধ করুন', 'prolex-child' ); ?>"></button>
</div>

<!-- Mini-cart drawer -->
<aside class="epbd-ph-mc" id="epbd-ph-mc" data-epbd-ph-mc hidden role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'আপনার কার্ট', 'prolex-child' ); ?>">
	<div class="epbd-ph-mc__panel">
		<div class="epbd-ph-mc__head">
			<span class="epbd-ph-mc__title">🛒 <?php esc_html_e( 'আপনার কার্ট', 'prolex-child' ); ?></span>
			<button type="button" class="epbd-ph-mc__close" data-epbd-ph-close aria-label="<?php esc_attr_e( 'বন্ধ করুন', 'prolex-child' ); ?>">✕</button>
		</div>
		<div class="epbd-ph-mc__body widget_shopping_cart_content">
			<?php echo epbd_ph_mini_cart_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</div>
	<button type="button" class="epbd-ph-mc__scrim" data-epbd-ph-close aria-label="<?php esc_attr_e( 'বন্ধ করুন', 'prolex-child' ); ?>"></button>
</aside>

<main id="content" class="site-content">
