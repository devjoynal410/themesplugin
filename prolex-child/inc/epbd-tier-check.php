<?php
/**
 * EPBD Blocksy Tier Check
 *
 * Adds Tools → Tier Check page with a one-click button that fetches the live
 * Blocksy product page and verifies the 1 / 5 / 10 / 20-site prices match the
 * canonical values (৫০০ / ২,০০০ / ৩,৮০০ / ৭,০০০).
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_submenu_page(
		'tools.php',
		'Tier Check',
		'Tier Check',
		'manage_options',
		'epbd-tier-check',
		'epbd_tier_check_render_page'
	);
} );

function epbd_tier_check_expected() {
	return array(
		1  => 500,
		5  => 2000,
		10 => 3800,
		20 => 7000,
	);
}

function epbd_tier_check_url() {
	return apply_filters( 'epbd_tier_check_url', home_url( '/product/blocksy/' ) );
}

/**
 * Convert Bangla digits to ASCII and strip commas/spaces; return int or null.
 */
function epbd_tier_check_to_int( $s ) {
	$bn = array( '০','১','২','৩','৪','৫','৬','৭','৮','৯' );
	$en = array( '0','1','2','3','4','5','6','7','8','9' );
	$s = str_replace( $bn, $en, $s );
	$s = preg_replace( '/[^0-9]/', '', $s );
	return ( $s === '' ) ? null : (int) $s;
}

/**
 * Convert ASCII int to Bangla digit string.
 */
function epbd_tier_check_bn( $n ) {
	$bn = array( '০','১','২','৩','৪','৫','৬','৭','৮','৯' );
	$en = array( '0','1','2','3','4','5','6','7','8','9' );
	return str_replace( $en, $bn, number_format( (int) $n ) );
}

/**
 * Fetch the page and validate tiers. Returns array of results.
 */
function epbd_tier_check_run() {
	$url = epbd_tier_check_url();
	$started = microtime( true );

	$res = wp_remote_get( $url, array(
		'timeout'     => 20,
		'redirection' => 3,
		'sslverify'   => false,
		'headers'     => array( 'Cache-Control' => 'no-cache' ),
	) );

	if ( is_wp_error( $res ) ) {
		return array( 'ok' => false, 'fatal' => 'Fetch failed: ' . $res->get_error_message(), 'url' => $url );
	}
	$code = wp_remote_retrieve_response_code( $res );
	$body = wp_remote_retrieve_body( $res );
	if ( $code !== 200 || ! $body ) {
		return array( 'ok' => false, 'fatal' => "HTTP $code from $url", 'url' => $url );
	}

	// Strip tags to plain text for searching.
	$text = wp_strip_all_tags( $body );
	// Normalise whitespace.
	$text = preg_replace( '/\s+/u', ' ', $text );

	$expected = epbd_tier_check_expected();
	$rows = array();
	$failed = 0;

	foreach ( $expected as $sites => $want ) {
		// Build patterns matching both ASCII and Bangla digits for the site count.
		$sites_bn = epbd_tier_check_bn( $sites );
		// Find an occurrence of "<sites> site" or "<sites> সাইট" then look ahead for ৳<digits>.
		$pat = '/(?:' . preg_quote( (string) $sites, '/' ) . '|' . preg_quote( $sites_bn, '/' ) . ')\s*(?:site|sites|সাইট)[^৳]{0,200}৳\s*([0-9০-৯,]{2,})/u';
		$got = null;
		if ( preg_match( $pat, $text, $m ) ) {
			$got = epbd_tier_check_to_int( $m[1] );
		}
		$ok = ( $got === (int) $want );
		if ( ! $ok ) { $failed++; }
		$rows[] = array(
			'sites'    => $sites,
			'expected' => (int) $want,
			'got'      => $got,
			'pass'     => $ok,
		);
	}

	return array(
		'ok'      => ( $failed === 0 ),
		'url'     => $url,
		'elapsed' => round( ( microtime( true ) - $started ) * 1000 ),
		'rows'    => $rows,
		'failed'  => $failed,
	);
}

function epbd_tier_check_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	$result = null;
	if ( isset( $_POST['epbd_tier_check_run'] ) && check_admin_referer( 'epbd_tier_check' ) ) {
		$result = epbd_tier_check_run();
	}
	?>
	<div class="wrap">
		<h1>🔍 Blocksy Tier Price Check</h1>
		<p>লাইভ পেজ থেকে ১ / ৫ / ১০ / ২০ সাইট টিয়ার প্রাইস ফেচ করে ক্যানোনিক্যাল ভ্যালুর সাথে মিলিয়ে দেখে।</p>
		<p><strong>URL:</strong> <code><?php echo esc_html( epbd_tier_check_url() ); ?></code></p>

		<form method="post" style="margin:20px 0;">
			<?php wp_nonce_field( 'epbd_tier_check' ); ?>
			<button type="submit" name="epbd_tier_check_run" value="1" class="button button-primary button-hero">
				▶ Run Tier Check
			</button>
		</form>

		<?php if ( $result ) :
			$expected = epbd_tier_check_expected();
			if ( ! empty( $result['fatal'] ) ) : ?>
				<div class="notice notice-error"><p><strong>FATAL:</strong> <?php echo esc_html( $result['fatal'] ); ?></p></div>
			<?php else : ?>
				<div class="notice notice-<?php echo $result['ok'] ? 'success' : 'error'; ?>">
					<p>
						<strong><?php echo $result['ok'] ? '✅ All tiers match' : '❌ ' . (int) $result['failed'] . ' tier(s) mismatch'; ?></strong>
						— fetched in <?php echo (int) $result['elapsed']; ?> ms.
					</p>
				</div>
				<table class="widefat striped" style="max-width:560px;">
					<thead><tr><th>Sites</th><th>Expected</th><th>Got</th><th>Status</th></tr></thead>
					<tbody>
					<?php foreach ( $result['rows'] as $r ) : ?>
						<tr>
							<td><?php echo (int) $r['sites']; ?></td>
							<td>৳<?php echo esc_html( number_format( $r['expected'] ) ); ?></td>
							<td><?php echo $r['got'] === null ? '<em>not found</em>' : '৳' . esc_html( number_format( $r['got'] ) ); ?></td>
							<td><?php echo $r['pass'] ? '<span style="color:#0a7d0a;font-weight:600;">✓ PASS</span>' : '<span style="color:#b32d2e;font-weight:600;">✗ FAIL</span>'; ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
}
