<?php
/**
 * Child theme WooCommerce wrapper.
 *
 * WC template hierarchy: when a theme provides woocommerce.php, it WINS
 * over single-product.php and archive-product.php. So we route both
 * single-product and archive layouts from here.
 *
 * On single product pages we wrap in .epbd-pdp (clean PDP layout,
 * gallery + summary grid, trust-signal row, polished related/upsell
 * grid). Archive pages get the default WC wrapper.
 *
 * v1.6.125 — fold single-product.php into woocommerce.php so .epbd-pdp
 * class actually reaches the page (previously single-product.php was
 * shadowed by this file and never loaded).
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header( 'shop' );

$is_pdp = function_exists( 'is_product' ) && is_product();

// On PDP we render our own .epbd-pdp__breadcrumb below. Remove the
// default WC breadcrumb hooked to woocommerce_before_main_content so we
// don't get two breadcrumb rows (theme + WC default). Archive pages still
// keep the default hook.
if ( $is_pdp ) {
    remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
}

// On WC archives (shop, product_cat, product_tag) we also render our own
// epbd-pdp__breadcrumb below, so strip the default WC breadcrumb hook so
// we never get two.
$is_wc_archive = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
if ( $is_wc_archive ) {
    remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
}

// Shared breadcrumb helpers (HTML + JSON-LD) live in inc/epbd-breadcrumb-helpers.php
// and are require'd from functions.php.
?>

<main id="primary" class="site-main<?php echo $is_pdp ? ' epbd-pdp' : ''; ?>">

	<?php do_action( 'woocommerce_before_main_content' ); ?>

	<?php if ( $is_pdp ) : ?>
		<div class="epbd-pdp__container">

			<?php if ( function_exists( 'woocommerce_breadcrumb' ) ) : ?>
				<nav class="epbd-pdp__breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'prolex' ); ?>">
					<?php
					// Capture WC's computed crumbs so we can emit matching JSON-LD.
					$epbd_pdp_crumbs = array();
					$grab = function ( $crumbs ) use ( &$epbd_pdp_crumbs ) {
						$epbd_pdp_crumbs = $crumbs;
						return $crumbs;
					};
					add_filter( 'woocommerce_get_breadcrumb', $grab, 999 );
					woocommerce_breadcrumb( array(
						'delimiter'   => '<span class="sep">/</span>',
						'wrap_before' => '<div class="woocommerce-breadcrumb">',
						'wrap_after'  => '</div>',
					) );
					remove_filter( 'woocommerce_get_breadcrumb', $grab, 999 );
					?>
				</nav>
				<?php
				$jsonld_items = array();
				foreach ( (array) $epbd_pdp_crumbs as $c ) {
					$jsonld_items[] = array(
						'name' => isset( $c[0] ) ? $c[0] : '',
						'item' => ! empty( $c[1] ) ? $c[1] : epbd_current_url(),
					);
				}
				// Ensure last item is self-referencing the PDP URL.
				if ( $jsonld_items ) {
					$last = count( $jsonld_items ) - 1;
					if ( empty( $jsonld_items[ $last ]['item'] ) ) {
						$jsonld_items[ $last ]['item'] = get_permalink();
					}
				}
				epbd_breadcrumb_jsonld( $jsonld_items );
				?>
			<?php endif; ?>

			<?php woocommerce_content(); ?>

			<?php
			$wa_raw  = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'whatsapp', '+880 19190 52411' ) : '+880 19190 52411';
			$wa_num  = preg_replace( '/[^0-9]/', '', $wa_raw );
			$wa_msg  = rawurlencode( 'আমি "' . get_the_title() . '" সম্পর্কে আরো জানতে চাই।' );
			$wa_url  = 'https://wa.me/' . $wa_num . '?text=' . $wa_msg;
			?>
			<section class="epbd-pdp__trust" aria-label="<?php esc_attr_e( 'Why buy from us', 'prolex' ); ?>">
				<ul class="epbd-pdp__trust-list">
					<li><span class="epbd-pdp__trust-ico" aria-hidden="true">✓</span><span>অরিজিনাল লাইসেন্স অ্যাক্টিভেশন</span></li>
					<li><span class="epbd-pdp__trust-ico" aria-hidden="true">⚡</span><span>ইনস্ট্যান্ট ডেলিভারি</span></li>
					<li><span class="epbd-pdp__trust-ico" aria-hidden="true">🛠️</span><span>ফ্রি ইনস্টলেশন সাপোর্ট</span></li>
					<li><span class="epbd-pdp__trust-ico" aria-hidden="true">↺</span><span>৩০ দিন রিফান্ড গ্যারান্টি</span></li>
					<li><span class="epbd-pdp__trust-ico" aria-hidden="true">💬</span><span>বাংলা সাপোর্ট ৮টা–১০টা</span></li>
					<li>
						<a class="epbd-pdp__trust-wa" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener noreferrer">
							WhatsApp-এ জিজ্ঞেস করুন
						</a>
					</li>
				</ul>
			</section>

		</div>
	<?php else : ?>
		<?php
		/**
		 * v1.7.11 — Replace the raw WC archive loop (overflowing thumbs,
		 * loud "Add to cart" buttons, no padding) with the shared EPBD
		 * modern archive renderer so /shop/ and /product-category/* match
		 * /plugins/ and /themes/. Falls back to the original
		 * woocommerce_content() if for some reason the helper is missing.
		 */
		$bc_label = '';
		$active_cat = '';
		if ( function_exists( 'is_shop' ) && is_shop() ) {
			$bc_label = __( 'Shop', 'prolex' );
		} elseif ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
			$bc_label   = single_term_title( '', false );
			$active_cat = (string) single_term_title( '', false );
		}
		if ( $bc_label ) {
			echo '<div class="epbd-pdp__container" style="padding-top:0">';
			epbd_render_archive_breadcrumb( $bc_label );
			echo '</div>';
		}

		if ( function_exists( 'epbd_modern_archive_render' ) && function_exists( 'prolex_products_catalog' ) ) {
			$all   = prolex_products_catalog();
			$items = $all;
			// On taxonomy archives, narrow by category label (best-effort match against catalog's 'cat').
			if ( $active_cat !== '' ) {
				$needle = mb_strtolower( $active_cat );
				$items  = array_values( array_filter( $all, function ( $p ) use ( $needle ) {
					$c = isset( $p['cat'] ) ? mb_strtolower( $p['cat'] ) : '';
					return $c !== '' && ( $c === $needle || mb_strpos( $c, $needle ) !== false || mb_strpos( $needle, $c ) !== false );
				} ) );
				if ( empty( $items ) ) { $items = $all; }
			}

			$total = count( $items );
			$is_cat_view = ( $active_cat !== '' );

			$eyebrow = $is_cat_view ? $active_cat : __( 'All Products', 'prolex' );
			$title   = $is_cat_view
				? sprintf( '%s — প্রিমিয়াম WordPress', $active_cat )
				: 'আমাদের সম্পূর্ণ প্রিমিয়াম কালেকশন';
			$sub     = $is_cat_view
				? sprintf( '%s ক্যাটাগরির সবগুলো প্রোডাক্ট — ১০০%% অরিজিনাল লাইসেন্সসহ, ফ্রি ইনস্টলেশন ও বাংলা সাপোর্ট।', $active_cat )
				: 'Theme, Page Builder, SEO, Performance, Security, Marketing, Forms — WordPress-এর জন্য সব প্রিমিয়াম টুল এক জায়গায়, ১০০% অরিজিনাল লাইসেন্সসহ।';

			$stats = array(
				array( (string) $total . '+', 'Premium Products' ),
				array( '১০০%',  'Original License' ),
				array( '৩ দিন',  'Money-back' ),
				array( '৯am–১০pm', 'বাংলা সাপোর্ট' ),
			);

			epbd_modern_archive_render( array(
				'eyebrow'     => $eyebrow,
				'title'       => $title,
				'sub'         => $sub,
				'items'       => $items,
				'features'    => array(),
				'stats'       => $stats,
				'singular'    => 'প্রোডাক্ট',
				'search_ph'   => 'প্রোডাক্ট খুঁজুন — যেমন: Divi, Rank Math, WP Rocket…',
				'empty_msg'   => 'কোনো প্রোডাক্ট পাওয়া যায়নি। অন্য কীওয়ার্ড বা ক্যাটাগরি ট্রাই করুন।',
				'show_chips'  => ! $is_cat_view, // chips only on /shop/, not on taxonomy archives.
				'instance_id' => 'epm-shop',
			) );
		} else {
			woocommerce_content();
		}
		?>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_main_content' ); ?>

</main>

<?php
// Sidebar intentionally NOT called — blog widget sidebar is hidden on WC pages via CSS.
get_footer( 'shop' );
