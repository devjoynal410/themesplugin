<?php
/**
 * Themes Plugin Pixel Perfect — Simple coupon system
 * Coupons stored in option `prolex_coupons` as code => {type, value, max, expires, active}.
 * Validation: prolex_validate_coupon($code, $subtotal) returns ['ok'=>bool, 'amount'=>float, 'pct'=>int, 'msg'=>string]
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------------------------------------------------------------------------
 * Tiered AUTO discount (no coupon code required)
 * Mirrors the JS in assets/js/main.js → window.PPCart.tierDiscount().
 * Single PHP source of truth for server-side order totals.
 *
 *   ৳5,000+   →  5%
 *   ৳10,000+  → 10%
 *   ৳20,000+  → 15%
 *   ৳50,000+  → 20%
 *
 * Tiers are filterable so the site owner can adjust without editing code.
 * Returns ['pct'=>int, 'amount'=>float, 'label'=>string]; amount=0 when no tier hits.
 * ------------------------------------------------------------------------- */
function prolex_tier_discount_tiers() {
    $tiers = array(
        array( 'min' => 50000, 'pct' => 20, 'label' => '৳৫০,০০০+' ),
        array( 'min' => 20000, 'pct' => 15, 'label' => '৳২০,০০০+' ),
        array( 'min' => 10000, 'pct' => 10, 'label' => '৳১০,০০০+' ),
        array( 'min' =>  5000, 'pct' =>  5, 'label' => '৳৫,০০০+'  ),
    );
    return apply_filters( 'prolex_tier_discount_tiers', $tiers );
}
function prolex_tier_discount( $subtotal ) {
    $subtotal = max( 0, (float) $subtotal );
    foreach ( prolex_tier_discount_tiers() as $t ) {
        if ( $subtotal >= (float) $t['min'] ) {
            $amount = round( $subtotal * (int) $t['pct'] / 100, 2 );
            return array( 'pct' => (int) $t['pct'], 'amount' => $amount, 'label' => (string) $t['label'] );
        }
    }
    return array( 'pct' => 0, 'amount' => 0.0, 'label' => '' );
}

function prolex_get_coupons() {
	$c = get_option( 'prolex_coupons', null );
	if ( ! is_array( $c ) ) {
		// seed defaults
		$c = array(
			'WELCOME5'   => array( 'type'=>'percent', 'value'=>5,  'max'=>0,    'min'=>0,    'expires'=>'', 'active'=>1, 'once'=>1, 'note'=>'নতুন কাস্টমার — প্রথম অর্ডারে ৫% ছাড় (লাইফটাইম ১ বার)' ),
			'WELCOME10'  => array( 'type'=>'percent', 'value'=>10, 'max'=>0,    'min'=>500,  'expires'=>'', 'active'=>1, 'note'=>'নতুন কাস্টমার — ১০% ছাড়' ),
			'EID500'     => array( 'type'=>'fixed',   'value'=>500, 'max'=>500, 'min'=>2000, 'expires'=>'', 'active'=>1, 'note'=>'৳৫০০ ফ্ল্যাট ডিসকাউন্ট' ),
			'SAVE20'     => array( 'type'=>'percent', 'value'=>20, 'max'=>3000, 'min'=>3000, 'expires'=>'', 'active'=>1, 'note'=>'৩০০০+ অর্ডারে ২০% (সর্বোচ্চ ৩,০০০)' ),
		);
		update_option( 'prolex_coupons', $c );
	} else {
		// Self-heal: ensure WELCOME5 (one-time per customer/IP) exists for legacy installs.
		if ( empty( $c['WELCOME5'] ) ) {
			$c['WELCOME5'] = array( 'type'=>'percent', 'value'=>5, 'max'=>0, 'min'=>0, 'expires'=>'', 'active'=>1, 'once'=>1, 'note'=>'নতুন কাস্টমার — প্রথম অর্ডারে ৫% ছাড় (লাইফটাইম ১ বার)' );
			update_option( 'prolex_coupons', $c );
		}
	}
	return $c;
}

/* ---------------------------------------------------------------------------
 * One-time-per-customer enforcement.
 * Storage: option `prolex_coupon_usage` => array(
 *    CODE => array( 'emails' => [..], 'users' => [..], 'ips' => [..] )
 * )
 * Any one of (email, user_id, IP) match → already used.
 * ------------------------------------------------------------------------- */
function prolex_coupon_visitor_ctx() {
	$ip = '';
	if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
		$ip = preg_replace( '/[^0-9a-f\.:]/i', '', (string) $_SERVER['REMOTE_ADDR'] );
	}
	$uid = (int) get_current_user_id();
	$email = '';
	if ( $uid ) {
		$u = get_userdata( $uid );
		if ( $u && ! empty( $u->user_email ) ) $email = strtolower( $u->user_email );
	}
	return array( 'ip' => $ip, 'user_id' => $uid, 'email' => $email );
}
function prolex_coupon_was_used( $code, $ctx = array() ) {
	$code = strtoupper( trim( (string) $code ) );
	if ( $code === '' ) return false;
	$all = (array) get_option( 'prolex_coupon_usage', array() );
	if ( empty( $all[ $code ] ) ) return false;
	$u = $all[ $code ];
	$emails = (array) ( $u['emails'] ?? array() );
	$users  = (array) ( $u['users']  ?? array() );
	$ips    = (array) ( $u['ips']    ?? array() );
	$email = strtolower( trim( (string) ( $ctx['email']   ?? '' ) ) );
	$uid   = (int) ( $ctx['user_id'] ?? 0 );
	$ip    = (string) ( $ctx['ip']    ?? '' );
	if ( $email && in_array( $email, $emails, true ) ) return true;
	if ( $uid   && in_array( $uid,   $users,  true ) ) return true;
	if ( $ip    && in_array( $ip,    $ips,    true ) ) return true;
	return false;
}
function prolex_coupon_mark_used( $code, $ctx = array() ) {
	$code = strtoupper( trim( (string) $code ) );
	if ( $code === '' ) return;
	$all = (array) get_option( 'prolex_coupon_usage', array() );
	$u = (array) ( $all[ $code ] ?? array() );
	$emails = (array) ( $u['emails'] ?? array() );
	$users  = (array) ( $u['users']  ?? array() );
	$ips    = (array) ( $u['ips']    ?? array() );
	$email = strtolower( trim( (string) ( $ctx['email']   ?? '' ) ) );
	$uid   = (int) ( $ctx['user_id'] ?? 0 );
	$ip    = (string) ( $ctx['ip']    ?? '' );
	if ( $email && ! in_array( $email, $emails, true ) ) $emails[] = $email;
	if ( $uid   && ! in_array( $uid,   $users,  true ) ) $users[]  = $uid;
	if ( $ip    && ! in_array( $ip,    $ips,    true ) ) $ips[]    = $ip;
	// Cap each list at 5000 to keep option row sane long-term.
	$all[ $code ] = array(
		'emails' => array_slice( array_values( array_unique( $emails ) ), -5000 ),
		'users'  => array_slice( array_values( array_unique( $users  ) ), -5000 ),
		'ips'    => array_slice( array_values( array_unique( $ips    ) ), -5000 ),
	);
	update_option( 'prolex_coupon_usage', $all, false );
}

function prolex_validate_coupon( $code, $subtotal, $ctx = array() ) {
	$code  = strtoupper( trim( (string) $code ) );
	$out   = array( 'ok'=>false, 'amount'=>0, 'pct'=>0, 'code'=>$code, 'msg'=>'' );
	if ( $code === '' )  { $out['msg'] = 'কুপন কোড দিন।'; return $out; }
	$all = prolex_get_coupons();
	if ( empty( $all[ $code ] ) ) { $out['msg'] = 'এই কুপনটি বৈধ নয়।'; return $out; }
	$c = $all[ $code ];
	if ( empty( $c['active'] ) )   { $out['msg'] = 'এই কুপনটি নিষ্ক্রিয়।'; return $out; }
	if ( ! empty( $c['expires'] ) && strtotime( $c['expires'] ) < time() ) { $out['msg'] = 'কুপনের মেয়াদ শেষ।'; return $out; }
	$min = (float) ( $c['min'] ?? 0 );
	if ( $min > 0 && $subtotal < $min ) {
		$out['msg'] = sprintf( 'ন্যূনতম ৳%s অর্ডারে প্রযোজ্য।', number_format_i18n( $min ) );
		return $out;
	}
	// One-time-per-customer enforcement (per email / per user / per IP, lifetime).
	if ( ! empty( $c['once'] ) ) {
		if ( empty( $ctx ) ) $ctx = prolex_coupon_visitor_ctx();
		if ( prolex_coupon_was_used( $code, $ctx ) ) {
			$out['msg'] = 'এই কুপনটি আপনি ইতিমধ্যে ব্যবহার করেছেন (১ বারই প্রযোজ্য)।';
			return $out;
		}
	}
	$amount = 0; $pct = 0;
	if ( ( $c['type'] ?? 'percent' ) === 'percent' ) {
		$pct    = (int) $c['value'];
		$amount = $subtotal * $pct / 100;
		if ( ! empty( $c['max'] ) ) $amount = min( $amount, (float) $c['max'] );
	} else {
		$amount = min( (float) $c['value'], $subtotal );
	}
	$out['ok'] = true; $out['amount'] = round( $amount, 2 ); $out['pct'] = $pct;
	$out['msg'] = sprintf( '✓ "%s" অ্যাপ্লাই — ৳%s ছাড়।', $code, number_format_i18n( $amount ) );
	return $out;
}

/* AJAX endpoint */
function prolex_ajax_validate_coupon() {
	// Light per-IP rate limit so this can't be brute-forced for valid codes.
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f\.:]/i', '', $_SERVER['REMOTE_ADDR'] ) : '0';
	$tkey = 'prolex_cpn_rl_' . md5( $ip );
	$hits = (int) get_transient( $tkey );
	if ( $hits > 30 ) {
		wp_send_json( array( 'ok' => false, 'amount' => 0, 'pct' => 0, 'msg' => 'অনেক চেষ্টা — একটু পরে আবার চেষ্টা করুন।' ) );
	}
	set_transient( $tkey, $hits + 1, 60 );

	$code = sanitize_text_field( wp_unslash( $_POST['code'] ?? '' ) );
	if ( strlen( $code ) > 32 ) $code = substr( $code, 0, 32 );
	$sub  = max( 0, (float) ( $_POST['subtotal'] ?? 0 ) );
	wp_send_json( prolex_validate_coupon( $code, $sub, prolex_coupon_visitor_ctx() ) );
}
add_action( 'wp_ajax_prolex_validate_coupon',        'prolex_ajax_validate_coupon' );
add_action( 'wp_ajax_nopriv_prolex_validate_coupon', 'prolex_ajax_validate_coupon' );

/* ---------------------------------------------------------------------------
 * Admin: Coupons screen under Tools
 * ------------------------------------------------------------------------- */
function prolex_coupons_admin_menu() {
	add_management_page( 'Themes Plugin Coupons', 'Themes Plugin Coupons', 'manage_options', 'epbd-coupons', 'prolex_coupons_admin_page' );
}
add_action( 'admin_menu', 'prolex_coupons_admin_menu' );

/* Duplicate / ghost admin-menu cleanup is now handled centrally by
 * inc/admin-menu-autofix.php (self-healing, logged, filterable). */

function prolex_coupons_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;
	/* ----- Bulk Generate handler ----- */
	if ( isset( $_POST['prolex_coupons_generate'] ) && check_admin_referer( 'prolex_coupons_generate' ) ) {
		$count   = max( 1, min( 200, (int) ( $_POST['gen_count']   ?? 10 ) ) );
		$prefix  = strtoupper( preg_replace( '/[^A-Z0-9]/', '', sanitize_text_field( wp_unslash( $_POST['gen_prefix'] ?? '' ) ) ) );
		if ( strlen( $prefix ) > 8 ) $prefix = substr( $prefix, 0, 8 );
		$len     = max( 4, min( 12, (int) ( $_POST['gen_len']     ?? 8 ) ) );
		$type    = ( ( $_POST['gen_type'] ?? 'percent' ) === 'fixed' ) ? 'fixed' : 'percent';
		$value   = max( 0, (float) ( $_POST['gen_value']   ?? 0 ) );
		$min     = max( 0, (float) ( $_POST['gen_min']     ?? 0 ) );
		$max     = max( 0, (float) ( $_POST['gen_max']     ?? 0 ) );
		$expires = sanitize_text_field( wp_unslash( $_POST['gen_expires'] ?? '' ) );
		$note    = sanitize_text_field( wp_unslash( $_POST['gen_note']    ?? '' ) );
		$all     = prolex_get_coupons();
		$created = array();
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // confusing chars (0/O, 1/I) বাদ
		$tries = 0; $max_tries = $count * 20;
		while ( count( $created ) < $count && $tries++ < $max_tries ) {
			$rand = '';
			for ( $i = 0; $i < $len; $i++ ) {
				$rand .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
			}
			$code = ( $prefix !== '' ? $prefix . '-' : '' ) . $rand;
			if ( isset( $all[ $code ] ) ) continue; // collision — retry
			$all[ $code ] = array(
				'type'    => $type,
				'value'   => $value,
				'min'     => $min,
				'max'     => $max,
				'expires' => $expires,
				'active'  => 1,
				'once'    => ! empty( $_POST['gen_once'] ) ? 1 : 0,
				'note'    => $note,
			);
			$created[] = $code;
		}
		update_option( 'prolex_coupons', $all );
		echo '<div class="notice notice-success"><p><strong>' . (int) count( $created ) . '</strong> টি কুপন জেনারেট হয়েছে:</p>'
		   . '<p><textarea readonly rows="' . max( 3, min( 12, (int) ceil( count( $created ) / 4 ) ) ) . '" style="width:100%;font-family:monospace;font-size:13px">'
		   . esc_textarea( implode( "\n", $created ) ) . '</textarea></p></div>';
	}
	if ( isset( $_POST['prolex_coupons_save'] ) && check_admin_referer( 'prolex_coupons_save' ) ) {
		$rows = (array) ( $_POST['rows'] ?? array() );
		$out = array();
		foreach ( $rows as $r ) {
			$code = strtoupper( sanitize_text_field( wp_unslash( $r['code'] ?? '' ) ) );
			if ( $code === '' ) continue;
			$out[ $code ] = array(
				'type'    => ( ( $r['type'] ?? 'percent' ) === 'fixed' ) ? 'fixed' : 'percent',
				'value'   => (float) ( $r['value'] ?? 0 ),
				'min'     => (float) ( $r['min']   ?? 0 ),
				'max'     => (float) ( $r['max']   ?? 0 ),
				'expires' => sanitize_text_field( wp_unslash( $r['expires'] ?? '' ) ),
				'active'  => ! empty( $r['active'] ) ? 1 : 0,
				'once'    => ! empty( $r['once'] ) ? 1 : 0,
				'note'    => sanitize_text_field( wp_unslash( $r['note'] ?? '' ) ),
			);
		}
		update_option( 'prolex_coupons', $out );
		echo '<div class="notice notice-success"><p>Coupons saved.</p></div>';
	}
	$coupons = prolex_get_coupons();
	// always render 3 extra empty rows
	$rows = array_values( array_map( function( $code, $c ){ $c['code']=$code; return $c; }, array_keys( $coupons ), $coupons ) );
	for ( $i=0; $i<3; $i++ ) $rows[] = array( 'code'=>'', 'type'=>'percent', 'value'=>'', 'min'=>'', 'max'=>'', 'expires'=>'', 'active'=>1, 'once'=>0, 'note'=>'' );
	?>
	<div class="wrap"><h1>Themes Plugin Coupons</h1>
	<h2 style="margin-top:20px">🎲 Bulk Generate (অটো-জেনারেট ইউনিক কুপন)</h2>
	<p>একসাথে অনেকগুলো ইউনিক random কুপন কোড তৈরি করুন (ক্যাম্পেইন/গিফট/অ্যাফিলিয়েটের জন্য)।</p>
	<form method="post" style="background:#fff;border:1px solid #c3c4c7;padding:12px 16px;margin-bottom:20px;border-radius:6px">
		<?php wp_nonce_field( 'prolex_coupons_generate' ); ?>
		<table class="form-table" role="presentation"><tbody>
		<tr>
			<th scope="row">কয়টি কোড?</th>
			<td><input type="number" name="gen_count" value="10" min="1" max="200" style="width:90px"> <span class="description">সর্বোচ্চ ২০০</span></td>
		</tr>
		<tr>
			<th scope="row">Prefix (ঐচ্ছিক)</th>
			<td><input type="text" name="gen_prefix" value="" maxlength="8" placeholder="EID" style="text-transform:uppercase;width:140px"> <span class="description">A–Z, 0–9 — সর্বোচ্চ ৮ অক্ষর</span></td>
		</tr>
		<tr>
			<th scope="row">Random অংশের দৈর্ঘ্য</th>
			<td><input type="number" name="gen_len" value="8" min="4" max="12" style="width:90px"></td>
		</tr>
		<tr>
			<th scope="row">Type</th>
			<td><select name="gen_type">
				<option value="percent">percent (%)</option>
				<option value="fixed">fixed (৳)</option>
			</select></td>
		</tr>
		<tr>
			<th scope="row">Value</th>
			<td><input type="number" name="gen_value" value="10" min="0" step="0.01" style="width:120px"></td>
		</tr>
		<tr>
			<th scope="row">Min Order (৳)</th>
			<td><input type="number" name="gen_min" value="0" min="0" step="0.01" style="width:120px"></td>
		</tr>
		<tr>
			<th scope="row">Max Discount (৳)</th>
			<td><input type="number" name="gen_max" value="0" min="0" step="0.01" style="width:120px"> <span class="description">০ = সীমাহীন</span></td>
		</tr>
		<tr>
			<th scope="row">Expires</th>
			<td><input type="date" name="gen_expires" value=""> <span class="description">খালি = মেয়াদ নেই</span></td>
		</tr>
	<tr>
		<th scope="row">One-time per customer</th>
		<td><label><input type="checkbox" name="gen_once" value="1"> প্রতিটি গ্রাহক (email / user / IP) মাত্র <strong>১ বার</strong> ব্যবহার করতে পারবে</label></td>
	</tr>
		<tr>
			<th scope="row">Note</th>
			<td><input type="text" name="gen_note" value="" style="width:100%" placeholder="ক্যাম্পেইনের নাম, ব্যবহার নির্দেশনা ইত্যাদি"></td>
		</tr>
		</tbody></table>
		<p><button class="button button-primary" name="prolex_coupons_generate" value="1">🎲 Generate Coupons</button>
		<span class="description" style="margin-left:10px">কোড ফরম্যাট: <code>PREFIX-XXXXXXXX</code> (collision-free)। জেনারেটের পরে নিচের টেবিলে দেখাবে — চাইলে edit করতে পারবেন।</span></p>
	</form>
	<hr>
	<h2>📋 সব কুপন</h2>
	<p>চেকআউটে গ্রাহকরা এই কোডগুলো ব্যবহার করতে পারবে। <strong>percent</strong> = % ছাড়, <strong>fixed</strong> = টাকা ছাড়। Max = সর্বোচ্চ ছাড় (০ = সীমাহীন)।</p>
	<form method="post"><?php wp_nonce_field( 'prolex_coupons_save' ); ?>
	<table class="widefat striped"><thead><tr>
		<th>Code</th><th>Type</th><th>Value</th><th>Min Order</th><th>Max Discount</th><th>Expires (YYYY-MM-DD)</th><th>Active</th><th title="One-time per customer">1x/Cust</th><th>Note</th>
	</tr></thead><tbody>
	<?php foreach ( $rows as $i => $r ) : ?>
	<tr>
		<td><input type="text" name="rows[<?php echo (int) $i; ?>][code]"    value="<?php echo esc_attr( $r['code'] ); ?>" placeholder="WELCOME10" style="text-transform:uppercase;width:140px"></td>
		<td><select name="rows[<?php echo (int) $i; ?>][type]">
			<option value="percent" <?php selected( $r['type'], 'percent' ); ?>>percent (%)</option>
			<option value="fixed"   <?php selected( $r['type'], 'fixed' );   ?>>fixed (৳)</option>
		</select></td>
		<td><input type="number" name="rows[<?php echo (int) $i; ?>][value]"   value="<?php echo esc_attr( $r['value'] ); ?>" min="0" step="0.01" style="width:90px"></td>
		<td><input type="number" name="rows[<?php echo (int) $i; ?>][min]"     value="<?php echo esc_attr( $r['min'] ); ?>"   min="0" step="0.01" style="width:90px"></td>
		<td><input type="number" name="rows[<?php echo (int) $i; ?>][max]"     value="<?php echo esc_attr( $r['max'] ); ?>"   min="0" step="0.01" style="width:90px"></td>
		<td><input type="date"   name="rows[<?php echo (int) $i; ?>][expires]" value="<?php echo esc_attr( $r['expires'] ); ?>"></td>
		<td><input type="checkbox" name="rows[<?php echo (int) $i; ?>][active]" value="1" <?php checked( ! empty( $r['active'] ) ); ?>></td>
		<td><input type="checkbox" name="rows[<?php echo (int) $i; ?>][once]"   value="1" <?php checked( ! empty( $r['once'] ) ); ?> title="One-time per customer (email/user/IP)"></td>
		<td><input type="text" name="rows[<?php echo (int) $i; ?>][note]" value="<?php echo esc_attr( $r['note'] ?? '' ); ?>" style="width:100%"></td>
	</tr>
	<?php endforeach; ?>
	</tbody></table>
	<p><button class="button button-primary" name="prolex_coupons_save" value="1">Save Coupons</button></p>
	</form></div>
	<?php
}