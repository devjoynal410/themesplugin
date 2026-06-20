<?php
/**
 * Themes Plugin Review-attribution Tracking (v1.0.0)
 * ------------------------------------------------------------
 * প্রতিটা রিভিউ কার্ডে "🛒 এই রিভিউ থেকে অর্ডার করুন" CTA থাকে
 * যেটার URL-এ ?rv=REVIEW_ID থাকে। এই module:
 *
 *   1. ?rv=ID দেখলে cookie সেট করে (configurable days, referral opts থেকে)
 *      এবং click counter বাড়ায় option `epbd_review_clicks`-এ।
 *   2. নতুন prolex_order তৈরি হলে cookie থেকে review_id নিয়ে
 *      `_po_review_id` postmeta-তে save করে।
 *   3. Tools → Referrals admin page-এ একটা "📊 Review ROI" টেবিল
 *      render করে — clicks, orders, revenue, paid commission।
 *
 * Dependencies: epbd-referral.php (uses epbd_ref_opts() if available).
 * @package prolex-child
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =========================================================
 * Helper: theme থেকে review list লোড
 * =======================================================*/
function epbd_review_get_list() {
	static $cache = null;
	if ( null !== $cache ) return $cache;
	$cfg = get_template_directory() . '/template-parts/landing/_config.php';
	if ( file_exists( $cfg ) ) {
		// _config.php শুধু $GLOBALS['prolex_landing'] সেট করে — safe to include।
		include_once $cfg;
	}
	$L = isset( $GLOBALS['prolex_landing']['reviews'] ) ? $GLOBALS['prolex_landing']['reviews'] : array();
	$out = array();
	foreach ( $L as $r ) {
		if ( empty( $r['id'] ) ) continue;
		$id = sanitize_title( $r['id'] );
		$out[ $id ] = array(
			'id'   => $id,
			'name' => isset( $r['name'] ) ? (string) $r['name'] : '',
			'role' => isset( $r['role'] ) ? (string) $r['role'] : '',
			'text' => isset( $r['text'] ) ? (string) $r['text'] : '',
		);
	}
	$cache = $out;
	return $out;
}

/* =========================================================
 * 1. ?rv=ID capture → cookie + click counter
 * =======================================================*/
add_action( 'init', function () {
	if ( empty( $_GET['rv'] ) || is_admin() ) return;
	$rv = sanitize_title( wp_unslash( $_GET['rv'] ) );
	if ( ! $rv ) return;
	$list = epbd_review_get_list();
	if ( ! isset( $list[ $rv ] ) ) return; // unknown id → ignore

	$days = 90;
	if ( function_exists( 'epbd_ref_opts' ) ) {
		$opts = epbd_ref_opts();
		if ( ! empty( $opts['cookie_days'] ) ) $days = max( 1, (int) $opts['cookie_days'] );
	}
	setcookie( 'epbd_rv', $rv, time() + DAY_IN_SECONDS * $days, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
	$_COOKIE['epbd_rv'] = $rv;

	// Click counter (per-day deduplicated via second cookie to reduce inflation).
	$today_key = 'epbd_rv_seen_' . gmdate( 'Ymd' );
	if ( empty( $_COOKIE[ $today_key ] ) ) {
		$clicks = get_option( 'epbd_review_clicks', array() );
		if ( ! is_array( $clicks ) ) $clicks = array();
		$clicks[ $rv ] = isset( $clicks[ $rv ] ) ? ( (int) $clicks[ $rv ] + 1 ) : 1;
		update_option( 'epbd_review_clicks', $clicks, false );

		// Per-day bucket so admin can filter by date range.
		$daily = get_option( 'epbd_review_clicks_daily', array() );
		if ( ! is_array( $daily ) ) $daily = array();
		$day = current_time( 'Y-m-d' );
		if ( ! isset( $daily[ $day ] ) || ! is_array( $daily[ $day ] ) ) $daily[ $day ] = array();
		$daily[ $day ][ $rv ] = isset( $daily[ $day ][ $rv ] ) ? ( (int) $daily[ $day ][ $rv ] + 1 ) : 1;
		// Keep only last 400 days to bound option size.
		if ( count( $daily ) > 400 ) {
			ksort( $daily );
			$daily = array_slice( $daily, -400, null, true );
		}
		update_option( 'epbd_review_clicks_daily', $daily, false );

		setcookie( $today_key, '1', time() + DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
	}
}, 2 );

/* =========================================================
 * 2. Order তৈরি হলে cookie → _po_review_id meta
 * =======================================================*/
add_action( 'save_post_prolex_order', function ( $post_id, $post, $update ) {
	if ( $update )                              return;
	if ( wp_is_post_revision( $post_id ) )      return;
	if ( get_post_meta( $post_id, '_po_review_id', true ) ) return;
	$rv = isset( $_COOKIE['epbd_rv'] ) ? sanitize_title( wp_unslash( $_COOKIE['epbd_rv'] ) ) : '';
	if ( ! $rv ) return;
	$list = epbd_review_get_list();
	if ( ! isset( $list[ $rv ] ) ) return;
	update_post_meta( $post_id, '_po_review_id', $rv );
}, 10, 3 );

/* =========================================================
 * 3. Admin: Orders list-এ একটা ছোট column
 * =======================================================*/
add_filter( 'manage_prolex_order_posts_columns', function ( $cols ) {
	$cols['epbd_review'] = '📝 Review';
	return $cols;
} );
add_action( 'manage_prolex_order_posts_custom_column', function ( $col, $post_id ) {
	if ( 'epbd_review' !== $col ) return;
	$rv = (string) get_post_meta( $post_id, '_po_review_id', true );
	if ( ! $rv ) { echo '<span style="color:#cbd5e1">—</span>'; return; }
	$list = epbd_review_get_list();
	$name = isset( $list[ $rv ]['name'] ) ? $list[ $rv ]['name'] : $rv;
	echo '<span title="' . esc_attr( $rv ) . '">' . esc_html( $name ) . '</span>';
}, 10, 2 );

/* =========================================================
 * 4. Referral admin page → "📊 Review ROI" report table
 * =======================================================*/
add_action( 'epbd_referral_admin_after', function () {
	global $wpdb;
	$list   = epbd_review_get_list();

	// ---------- 1. Read & sanitize filters from GET ----------
	$preset    = isset( $_GET['rv_preset'] ) ? sanitize_key( wp_unslash( $_GET['rv_preset'] ) ) : '';
	$filter_id = isset( $_GET['rv_id'] ) ? sanitize_title( wp_unslash( $_GET['rv_id'] ) ) : '';
	$from_in   = isset( $_GET['rv_from'] ) ? sanitize_text_field( wp_unslash( $_GET['rv_from'] ) ) : '';
	$to_in     = isset( $_GET['rv_to'] )   ? sanitize_text_field( wp_unslash( $_GET['rv_to'] ) )   : '';

	$today = current_time( 'Y-m-d' );
	$presets = array(
		'today'      => array( $today,                                                   $today, 'আজ' ),
		'yesterday'  => array( gmdate( 'Y-m-d', strtotime( $today . ' -1 day' ) ),       gmdate( 'Y-m-d', strtotime( $today . ' -1 day' ) ), 'গতকাল' ),
		'7d'         => array( gmdate( 'Y-m-d', strtotime( $today . ' -6 days' ) ),      $today, 'শেষ 7 দিন' ),
		'30d'        => array( gmdate( 'Y-m-d', strtotime( $today . ' -29 days' ) ),     $today, 'শেষ 30 দিন' ),
		'this_month' => array( gmdate( 'Y-m-01' ),                                        $today, 'এই মাস' ),
		'last_month' => array( gmdate( 'Y-m-01', strtotime( 'first day of last month' ) ), gmdate( 'Y-m-t', strtotime( 'last day of last month' ) ), 'গত মাস' ),
		'90d'        => array( gmdate( 'Y-m-d', strtotime( $today . ' -89 days' ) ),     $today, 'শেষ 90 দিন' ),
		'ytd'        => array( gmdate( 'Y-01-01' ),                                       $today, 'এ বছর' ),
		'all'        => array( '',                                                        '',     'সব সময়' ),
	);
	if ( $preset && isset( $presets[ $preset ] ) ) {
		$from = $presets[ $preset ][0];
		$to   = $presets[ $preset ][1];
	} else {
		$from = ( $from_in && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from_in ) ) ? $from_in : '';
		$to   = ( $to_in   && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to_in ) )   ? $to_in   : '';
		// Default = last 30 days when nothing passed.
		if ( ! $from && ! $to && '' === $preset ) {
			$from   = $presets['30d'][0];
			$to     = $presets['30d'][1];
			$preset = '30d';
		}
	}
	if ( $from && $to && strtotime( $from ) > strtotime( $to ) ) { $tmp = $from; $from = $to; $to = $tmp; }

	// ---------- 2. Aggregate orders (date + reviewer scoped) ----------
	$where  = array( "pm.meta_key = '_po_review_id'", "p.post_type = 'prolex_order'" );
	$params = array();
	if ( $from ) { $where[] = "p.post_date >= %s"; $params[] = $from . ' 00:00:00'; }
	if ( $to )   { $where[] = "p.post_date <= %s"; $params[] = $to   . ' 23:59:59'; }
	if ( $filter_id ) { $where[] = "pm.meta_value = %s"; $params[] = $filter_id; }
	$where_sql = implode( ' AND ', $where );

	$sql = "
		SELECT pm.meta_value                                            AS review_id,
		       COUNT(DISTINCT pm.post_id)                               AS orders_n,
		       COALESCE(SUM(CAST(pm_total.meta_value AS DECIMAL(12,2))),0) AS revenue,
		       COALESCE(SUM(CAST(pm_paid.meta_value  AS DECIMAL(12,2))),0) AS bonus_paid
		FROM   {$wpdb->postmeta} pm
		INNER JOIN {$wpdb->posts}    p        ON p.ID         = pm.post_id
		LEFT  JOIN {$wpdb->postmeta} pm_total ON pm_total.post_id = pm.post_id AND pm_total.meta_key = '_po_total'
		LEFT  JOIN {$wpdb->postmeta} pm_paid  ON pm_paid.post_id  = pm.post_id AND pm_paid.meta_key  = '_epbd_ref_credited'
		WHERE  $where_sql
		GROUP BY pm.meta_value
	";
	$rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A );

	// ---------- 3. Aggregate clicks from per-day store (range-scoped) ----------
	$daily   = get_option( 'epbd_review_clicks_daily', array() );
	$legacy  = get_option( 'epbd_review_clicks', array() ); // for back-compat when no range
	if ( ! is_array( $daily ) )  $daily  = array();
	if ( ! is_array( $legacy ) ) $legacy = array();

	$clicks = array();
	if ( ! $from && ! $to ) {
		// "All time" → start from legacy aggregate, then add anything in daily not yet counted (forward-only).
		$clicks = array_map( 'intval', $legacy );
		foreach ( $daily as $day => $bucket ) {
			foreach ( (array) $bucket as $id => $n ) {
				if ( ! isset( $clicks[ $id ] ) ) $clicks[ $id ] = (int) $n;
			}
		}
	} else {
		foreach ( $daily as $day => $bucket ) {
			if ( $from && $day < $from ) continue;
			if ( $to   && $day > $to )   continue;
			foreach ( (array) $bucket as $id => $n ) {
				if ( $filter_id && $id !== $filter_id ) continue;
				$clicks[ $id ] = isset( $clicks[ $id ] ) ? ( $clicks[ $id ] + (int) $n ) : (int) $n;
			}
		}
	}

	$by_id = array();
	foreach ( (array) $rows as $r ) {
		$by_id[ (string) $r['review_id'] ] = $r;
	}

	// Build a unified row per known review (and append any unknown legacy ids).
	$base_ids = $filter_id ? array( $filter_id ) : array_keys( $list );
	$all_ids  = array_unique( array_merge( $base_ids, array_keys( $by_id ), array_keys( $clicks ) ) );
	$report  = array();
	foreach ( $all_ids as $id ) {
		$id = (string) $id;
		if ( $filter_id && $id !== $filter_id ) continue;
		$report[] = array(
			'id'       => $id,
			'name'     => isset( $list[ $id ]['name'] ) ? $list[ $id ]['name'] : '(unknown)',
			'snippet'  => isset( $list[ $id ]['text'] ) ? wp_trim_words( $list[ $id ]['text'], 12, '…' ) : '',
			'clicks'   => isset( $clicks[ $id ] ) ? (int) $clicks[ $id ] : 0,
			'orders'   => isset( $by_id[ $id ]['orders_n'] ) ? (int) $by_id[ $id ]['orders_n'] : 0,
			'revenue'  => isset( $by_id[ $id ]['revenue'] ) ? (float) $by_id[ $id ]['revenue'] : 0.0,
			'bonus'    => isset( $by_id[ $id ]['bonus_paid'] ) ? (float) $by_id[ $id ]['bonus_paid'] : 0.0,
		);
	}
	// Sort: revenue desc, then clicks desc.
	usort( $report, function ( $a, $b ) {
		if ( $a['revenue'] === $b['revenue'] ) return $b['clicks'] <=> $a['clicks'];
		return $b['revenue'] <=> $a['revenue'];
	} );

	$tot_clicks  = array_sum( wp_list_pluck( $report, 'clicks' ) );
	$tot_orders  = array_sum( wp_list_pluck( $report, 'orders' ) );
	$tot_rev     = array_sum( wp_list_pluck( $report, 'revenue' ) );
	$tot_bonus   = array_sum( wp_list_pluck( $report, 'bonus' ) );
	$conv_rate   = $tot_clicks > 0 ? round( ( $tot_orders / $tot_clicks ) * 100, 1 ) : 0;

	$range_label = ( $from || $to ) ? esc_html( ( $from ?: '…' ) . ' → ' . ( $to ?: '…' ) ) : 'সব সময়';
	if ( $preset && isset( $presets[ $preset ] ) ) $range_label = esc_html( $presets[ $preset ][2] );
	?>
	<h2 style="margin-top:32px">📊 Review ROI — কোন রিভিউ থেকে কত অর্ডার</h2>
	<p class="description" style="max-width:780px">
		প্রতিটা রিভিউ কার্ডে যে <em>“🛒 এই রিভিউ থেকে অর্ডার করুন”</em> বাটন আছে — তাতে ক্লিক ট্র্যাক হয়,
		এবং ভিজিটর সেই session-এ অর্ডার করলে অর্ডার-এ <code>_po_review_id</code> meta save হয়।
		নিচের টেবিলে নির্দিষ্ট সময় ও reviewer-এর জন্য <strong>click → order → revenue → commission</strong> দেখা যায়।
	</p>

	<?php
	// Preserve required GET vars in the form (page=…).
	$keep = array();
	foreach ( array( 'page', 'post_type' ) as $k ) {
		if ( isset( $_GET[ $k ] ) ) $keep[ $k ] = sanitize_text_field( wp_unslash( $_GET[ $k ] ) );
	}
	?>
	<form method="get" style="background:#fff;border:1px solid #c3c4c7;padding:14px 18px;border-radius:8px;max-width:1100px;margin:12px 0;display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end">
		<?php foreach ( $keep as $k => $v ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $v ); ?>">
		<?php endforeach; ?>
		<div>
			<label style="display:block;font-size:12px;color:#475569;font-weight:600;margin-bottom:4px">Preset</label>
			<select name="rv_preset" onchange="this.form.querySelector('[name=rv_from]').value='';this.form.querySelector('[name=rv_to]').value='';">
				<option value="">— Custom —</option>
				<?php foreach ( $presets as $k => $p ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $preset, $k ); ?>><?php echo esc_html( $p[2] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div>
			<label style="display:block;font-size:12px;color:#475569;font-weight:600;margin-bottom:4px">From</label>
			<input type="date" name="rv_from" value="<?php echo esc_attr( $from ); ?>" onchange="this.form.querySelector('[name=rv_preset]').value='';">
		</div>
		<div>
			<label style="display:block;font-size:12px;color:#475569;font-weight:600;margin-bottom:4px">To</label>
			<input type="date" name="rv_to" value="<?php echo esc_attr( $to ); ?>" onchange="this.form.querySelector('[name=rv_preset]').value='';">
		</div>
		<div style="min-width:220px">
			<label style="display:block;font-size:12px;color:#475569;font-weight:600;margin-bottom:4px">Reviewer</label>
			<select name="rv_id">
				<option value="">— সব রিভিউয়ার —</option>
				<?php foreach ( $list as $rid => $rv ) : ?>
					<option value="<?php echo esc_attr( $rid ); ?>" <?php selected( $filter_id, $rid ); ?>><?php echo esc_html( $rv['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div style="display:flex;gap:6px">
			<button type="submit" class="button button-primary">Apply filter</button>
			<a class="button" href="<?php echo esc_url( add_query_arg( $keep, admin_url( 'edit.php?post_type=prolex_order&page=epbd-referral' ) ) ); ?>">Reset</a>
		</div>
		<div style="flex-basis:100%;font-size:12px;color:#64748b">
			দেখানো রেঞ্জ: <strong><?php echo $range_label; ?></strong>
			<?php if ( $filter_id ) : ?> · Reviewer: <strong><?php echo esc_html( isset( $list[ $filter_id ]['name'] ) ? $list[ $filter_id ]['name'] : $filter_id ); ?></strong><?php endif; ?>
		</div>
	</form>

	<div style="display:grid;grid-template-columns:repeat(4,minmax(140px,1fr));gap:10px;max-width:880px;margin:10px 0 18px">
		<div style="background:#eef2ff;border-radius:10px;padding:12px;text-align:center"><div style="font-size:11px;color:#4338ca;text-transform:uppercase">Total clicks</div><div style="font-size:22px;font-weight:700;color:#312e81"><?php echo (int) $tot_clicks; ?></div></div>
		<div style="background:#dcfce7;border-radius:10px;padding:12px;text-align:center"><div style="font-size:11px;color:#166534;text-transform:uppercase">Orders</div><div style="font-size:22px;font-weight:700;color:#166534"><?php echo (int) $tot_orders; ?></div></div>
		<div style="background:#fef3c7;border-radius:10px;padding:12px;text-align:center"><div style="font-size:11px;color:#92400e;text-transform:uppercase">Revenue</div><div style="font-size:22px;font-weight:700;color:#92400e">৳<?php echo number_format( $tot_rev, 0 ); ?></div></div>
		<div style="background:#fce7f3;border-radius:10px;padding:12px;text-align:center"><div style="font-size:11px;color:#9d174d;text-transform:uppercase">Conv. rate</div><div style="font-size:22px;font-weight:700;color:#9d174d"><?php echo esc_html( $conv_rate ); ?>%</div></div>
	</div>

	<?php if ( empty( $report ) ) : ?>
		<p><em>এখনো কোনো review ক্লিক বা অর্ডার রেকর্ড হয়নি।</em></p>
	<?php else : ?>
	<table class="widefat striped" style="max-width:1100px">
		<thead><tr>
			<th>#</th>
			<th>Reviewer</th>
			<th>Snippet</th>
			<th style="text-align:right">Clicks</th>
			<th style="text-align:right">Orders</th>
			<th style="text-align:right">Conv %</th>
			<th style="text-align:right">Revenue</th>
			<th style="text-align:right">Commission paid</th>
			<th>ID</th>
		</tr></thead>
		<tbody>
		<?php $i = 1; foreach ( $report as $row ) :
			$conv = $row['clicks'] > 0 ? round( ( $row['orders'] / $row['clicks'] ) * 100, 1 ) : 0; ?>
			<tr>
				<td><?php echo $i++; ?></td>
				<td><strong><?php echo esc_html( $row['name'] ); ?></strong></td>
				<td style="color:#475569;font-size:13px;max-width:380px"><?php echo esc_html( $row['snippet'] ); ?></td>
				<td style="text-align:right;font-variant-numeric:tabular-nums"><?php echo (int) $row['clicks']; ?></td>
				<td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:600;color:<?php echo $row['orders'] ? '#166534' : '#94a3b8'; ?>"><?php echo (int) $row['orders']; ?></td>
				<td style="text-align:right;font-variant-numeric:tabular-nums"><?php echo esc_html( $conv ); ?>%</td>
				<td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:600;color:#92400e">৳<?php echo number_format( $row['revenue'], 2 ); ?></td>
				<td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:600;color:#15803d">৳<?php echo number_format( $row['bonus'], 2 ); ?></td>
				<td><code style="font-size:11px"><?php echo esc_html( $row['id'] ); ?></code></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<tfoot><tr style="background:#f8fafc;font-weight:700">
			<td colspan="3" style="text-align:right">মোট →</td>
			<td style="text-align:right"><?php echo (int) $tot_clicks; ?></td>
			<td style="text-align:right"><?php echo (int) $tot_orders; ?></td>
			<td style="text-align:right"><?php echo esc_html( $conv_rate ); ?>%</td>
			<td style="text-align:right;color:#92400e">৳<?php echo number_format( $tot_rev, 2 ); ?></td>
			<td style="text-align:right;color:#15803d">৳<?php echo number_format( $tot_bonus, 2 ); ?></td>
			<td></td>
		</tr></tfoot>
	</table>
	<?php endif; ?>

	<p style="margin-top:12px">
		<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'epbd_rv_reset', 1 ), 'epbd_rv_reset' ) ); ?>"
		   class="button button-secondary"
		   onclick="return confirm('সব review click counter (০ থেকে) reset করতে চান?');">
			🔁 Click counters reset
		</a>
	</p>
	<?php
} );

// Click-counter reset handler.
add_action( 'admin_init', function () {
	if ( empty( $_GET['epbd_rv_reset'] ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;
	check_admin_referer( 'epbd_rv_reset' );
	update_option( 'epbd_review_clicks', array(), false );
	wp_safe_redirect( remove_query_arg( array( 'epbd_rv_reset', '_wpnonce' ) ) );
	exit;
} );
