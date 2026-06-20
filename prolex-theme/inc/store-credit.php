<?php
/**
 * Themes Plugin Store Credit — ledger-based credit system.
 *
 * Per-user credit balance stored as a ledger in user_meta `_epbd_credit_ledger`
 * (array of entries: amount, reason, ref, ts, admin_id). Balance = sum of amounts.
 *
 * Features:
 *  - Helpers: get_balance / add_credit / deduct_credit / get_ledger
 *  - Admin: Tools → Themes Plugin Store Credit (search user, view ledger, add/deduct with note)
 *  - Users list: "Store Credit" column
 *  - Shortcode: [epbd_store_credit] for account page
 *  - Checkout: opt-in apply via $_POST['use_credit']=1; hooks into
 *    prolex_apply_store_credit filter + prolex_store_credit_used action.
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* =================================================================
 * 1) Core helpers
 * ================================================================= */

if ( ! function_exists( 'prolex_credit_get_ledger' ) ) {
	function prolex_credit_get_ledger( $user_id ) {
		$user_id = (int) $user_id;
		if ( ! $user_id ) return array();
		$ledger = get_user_meta( $user_id, '_epbd_credit_ledger', true );
		return is_array( $ledger ) ? $ledger : array();
	}
}

if ( ! function_exists( 'prolex_credit_get_balance' ) ) {
	function prolex_credit_get_balance( $user_id ) {
		$ledger = prolex_credit_get_ledger( $user_id );
		$bal    = 0.0;
		foreach ( $ledger as $entry ) $bal += (float) ( $entry['amount'] ?? 0 );
		return round( $bal, 2 );
	}
}

if ( ! function_exists( 'prolex_credit_get_balance_by_email' ) ) {
	function prolex_credit_get_balance_by_email( $email ) {
		$user = get_user_by( 'email', sanitize_email( $email ) );
		return $user ? prolex_credit_get_balance( $user->ID ) : 0.0;
	}
}

if ( ! function_exists( 'prolex_credit_add_entry' ) ) {
	/**
	 * Append a ledger entry. Positive amount = credit added; negative = used.
	 *
	 * @param int    $user_id
	 * @param float  $amount    Use positive number to ADD, negative to DEDUCT.
	 * @param string $reason    Free-text reason / note.
	 * @param string $ref       Optional reference (order ID, refund ID, etc.).
	 * @return bool
	 */
	function prolex_credit_add_entry( $user_id, $amount, $reason = '', $ref = '' ) {
		$user_id = (int) $user_id;
		$amount  = round( (float) $amount, 2 );
		if ( ! $user_id || 0.0 === $amount ) return false;
		$ledger   = prolex_credit_get_ledger( $user_id );
		$ledger[] = array(
			'amount'   => $amount,
			'reason'   => sanitize_text_field( $reason ),
			'ref'      => sanitize_text_field( $ref ),
			'ts'       => time(),
			'admin_id' => (int) get_current_user_id(),
		);
		update_user_meta( $user_id, '_epbd_credit_ledger', $ledger );
		return true;
	}
}

if ( ! function_exists( 'prolex_credit_format' ) ) {
	function prolex_credit_format( $amount ) {
		$n = function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( (float) $amount, 0 ) ) : number_format_i18n( (float) $amount, 0 );
		return '৳' . $n;
	}
}

/* =================================================================
 * 2) Checkout integration
 * ================================================================= */

add_filter( 'prolex_apply_store_credit', function ( $credit_used, $subtotal, $email, $user_id ) {
	if ( empty( $_POST['use_credit'] ) ) return $credit_used;
	$user_id = (int) $user_id;
	if ( ! $user_id ) {
		$u = get_user_by( 'email', sanitize_email( $email ) );
		$user_id = $u ? $u->ID : 0;
	}
	if ( ! $user_id ) return $credit_used;
	$balance = prolex_credit_get_balance( $user_id );
	if ( $balance <= 0 ) return $credit_used;
	$apply = min( $balance, (float) $subtotal );
	return round( $apply, 2 );
}, 10, 4 );

add_action( 'prolex_store_credit_used', function ( $credit_used, $order_id, $user_id, $email ) {
	$user_id = (int) $user_id;
	if ( ! $user_id ) {
		$u = get_user_by( 'email', sanitize_email( $email ) );
		$user_id = $u ? $u->ID : 0;
	}
	if ( ! $user_id ) return;
	prolex_credit_add_entry(
		$user_id,
		-1 * abs( (float) $credit_used ),
		sprintf( __( 'অর্ডার #%d-এ store credit ব্যবহৃত', 'prolex' ), $order_id ),
		'order:' . $order_id
	);
}, 10, 4 );

/* =================================================================
 * 3) Shortcode for account page: [epbd_store_credit]
 * ================================================================= */

add_shortcode( 'epbd_store_credit', function () {
	if ( ! is_user_logged_in() ) return '';
	$uid     = get_current_user_id();
	$balance = prolex_credit_get_balance( $uid );
	$ledger  = prolex_credit_get_ledger( $uid );

	// Stats
	$earned = 0.0; $used = 0.0;
	foreach ( $ledger as $e ) {
		$amt = (float) ( $e['amount'] ?? 0 );
		if ( $amt >= 0 ) $earned += $amt; else $used += abs( $amt );
	}
	$checkout_url = function_exists( 'prolex_url' ) ? prolex_url( 'checkout' ) : home_url( '/checkout/' );
	$shop_url     = function_exists( 'prolex_url' ) ? prolex_url( 'shop' )     : home_url( '/shop/' );
	$wa_raw       = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_whatsapp', '8801919052411' ) : '8801919052411';
	$wa_digits    = preg_replace( '/[^0-9]/', '', $wa_raw );
	$email        = function_exists( 'prolex_child_get' ) ? (string) prolex_child_get( 'header_email', 'admin@themesplugin.net' ) : 'admin@themesplugin.net';
	$user         = wp_get_current_user();
	$wa_msg       = rawurlencode( sprintf( "আসসালামু আলাইকুম। আমি %s (%s) — আমার একাউন্টে Store Credit যোগ করার জন্য রিকোয়েস্ট করছি।\n\nঅর্ডার নং: \nকারণ: \nপরিমাণ: ", $user->display_name, $user->user_email ) );
	$wa_url       = 'https://wa.me/' . $wa_digits . '?text=' . $wa_msg;
	$mail_url     = 'mailto:' . $email . '?subject=' . rawurlencode( 'Store Credit Request — ' . $user->user_email ) . '&body=' . $wa_msg;

	ob_start();
	?>
	<div class="epbd-credit">

		<div class="epbd-credit__hero">
			<div class="epbd-credit__hero-main">
				<p class="epbd-credit__label">💳 <?php esc_html_e( 'আপনার Store Credit ব্যালেন্স', 'prolex' ); ?></p>
				<p class="epbd-credit__balance"><?php echo esc_html( prolex_credit_format( $balance ) ); ?></p>
				<p class="epbd-credit__hint">
					<?php esc_html_e( 'চেকআউটে "Store Credit ব্যবহার করুন" টিক দিলে এই ব্যালেন্স স্বয়ংক্রিয়ভাবে অর্ডার থেকে কাটা হবে।', 'prolex' ); ?>
				</p>
				<div class="epbd-credit__cta">
					<?php if ( $balance > 0 ) : ?>
						<a class="epbd-credit__btn epbd-credit__btn--primary" href="<?php echo esc_url( $shop_url ); ?>">🛒 <?php esc_html_e( 'এখনই শপিং করুন', 'prolex' ); ?></a>
					<?php endif; ?>
					<a class="epbd-credit__btn epbd-credit__btn--ghost" href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener">💬 <?php esc_html_e( 'Credit রিকোয়েস্ট', 'prolex' ); ?></a>
				</div>
			</div>
			<div class="epbd-credit__stats">
				<div class="epbd-credit__stat">
					<span class="epbd-credit__stat-label"><?php esc_html_e( 'মোট আয়', 'prolex' ); ?></span>
					<span class="epbd-credit__stat-val pos">+<?php echo esc_html( prolex_credit_format( $earned ) ); ?></span>
				</div>
				<div class="epbd-credit__stat">
					<span class="epbd-credit__stat-label"><?php esc_html_e( 'মোট ব্যবহৃত', 'prolex' ); ?></span>
					<span class="epbd-credit__stat-val neg">−<?php echo esc_html( prolex_credit_format( $used ) ); ?></span>
				</div>
				<div class="epbd-credit__stat">
					<span class="epbd-credit__stat-label"><?php esc_html_e( 'লেনদেন', 'prolex' ); ?></span>
					<span class="epbd-credit__stat-val"><?php echo esc_html( number_format_i18n( count( $ledger ) ) ); ?></span>
				</div>
			</div>
		</div>

		<div class="epbd-credit__earn">
			<h4>🎁 <?php esc_html_e( 'যেভাবে Store Credit পাবেন', 'prolex' ); ?></h4>
			<div class="epbd-credit__earn-grid">
				<div class="epbd-credit__earn-card"><span class="epbd-credit__earn-ico">↩️</span><strong><?php esc_html_e( 'রিফান্ডের পরিবর্তে ক্রেডিট', 'prolex' ); ?></strong><span><?php esc_html_e( 'অর্ডার ক্যান্সেল / রিফান্ড হলে ১০০% credit পাবেন (cash refund-এর চেয়ে দ্রুত)।', 'prolex' ); ?></span></div>
				<div class="epbd-credit__earn-card"><span class="epbd-credit__earn-ico">🤝</span><strong><?php esc_html_e( 'রেফারেল বোনাস', 'prolex' ); ?></strong><span><?php esc_html_e( 'বন্ধুকে রেফার করে কেনাকাটা করালে ৫% credit পাবেন।', 'prolex' ); ?></span></div>
				<div class="epbd-credit__earn-card"><span class="epbd-credit__earn-ico">⭐</span><strong><?php esc_html_e( 'রিভিউ ও ফিডব্যাক', 'prolex' ); ?></strong><span><?php esc_html_e( 'প্রোডাক্ট রিভিউ / Facebook রিভিউ দিলে ৳৫০–৳২০০ credit।', 'prolex' ); ?></span></div>
				<div class="epbd-credit__earn-card"><span class="epbd-credit__earn-ico">🎉</span><strong><?php esc_html_e( 'অফার ও কম্পেনসেশন', 'prolex' ); ?></strong><span><?php esc_html_e( 'বিশেষ ক্যাম্পেইন বা সার্ভিস ডিলে অতিরিক্ত credit বোনাস।', 'prolex' ); ?></span></div>
			</div>
			<p class="epbd-credit__earn-foot">
				<?php esc_html_e( 'রিকোয়েস্ট পাঠাতে', 'prolex' ); ?>
				<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WhatsApp', 'prolex' ); ?></a>
				<?php esc_html_e( 'অথবা', 'prolex' ); ?>
				<a href="<?php echo esc_url( $mail_url ); ?>"><?php echo esc_html( $email ); ?></a>
				<?php esc_html_e( '— ২৪–৪৮ ঘণ্টার মধ্যে credit যোগ হবে।', 'prolex' ); ?>
			</p>
		</div>

		<div class="epbd-credit__ledger">
			<h4>📜 <?php esc_html_e( 'লেনদেন ইতিহাস', 'prolex' ); ?> <small>(<?php echo esc_html( number_format_i18n( count( $ledger ) ) ); ?>)</small></h4>
			<?php if ( ! empty( $ledger ) ) : ?>
				<div class="epbd-credit__table-wrap">
					<table class="epbd-credit__table">
						<thead><tr><th><?php esc_html_e( 'তারিখ', 'prolex' ); ?></th><th><?php esc_html_e( 'বিবরণ', 'prolex' ); ?></th><th><?php esc_html_e( 'রেফারেন্স', 'prolex' ); ?></th><th class="num"><?php esc_html_e( 'পরিমাণ', 'prolex' ); ?></th></tr></thead>
						<tbody>
						<?php foreach ( array_reverse( $ledger ) as $e ) :
							$amt = (float) ( $e['amount'] ?? 0 );
							$pos = $amt >= 0;
							$ref = (string) ( $e['ref'] ?? '' );
						?>
							<tr>
								<td><time datetime="<?php echo esc_attr( date_i18n( 'c', (int) ( $e['ts'] ?? 0 ) ) ); ?>"><?php echo esc_html( date_i18n( 'd M Y', (int) ( $e['ts'] ?? 0 ) ) ); ?></time></td>
								<td><span class="epbd-credit__badge <?php echo $pos ? 'pos' : 'neg'; ?>"><?php echo $pos ? esc_html__( 'যোগ', 'prolex' ) : esc_html__( 'ব্যবহার', 'prolex' ); ?></span> <?php echo esc_html( $e['reason'] ?? '' ); ?></td>
								<td><?php echo $ref ? '<code>' . esc_html( $ref ) . '</code>' : '—'; ?></td>
								<td class="num <?php echo $pos ? 'pos' : 'neg'; ?>"><?php echo esc_html( ( $pos ? '+' : '−' ) . prolex_credit_format( abs( $amt ) ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<div class="epbd-credit__empty">
					<span class="epbd-credit__empty-ico">💰</span>
					<strong><?php esc_html_e( 'এখনো কোনো credit লেনদেন নেই', 'prolex' ); ?></strong>
					<span><?php esc_html_e( 'প্রথম অর্ডার, রিভিউ অথবা রেফারেল থেকে credit আয় শুরু করুন।', 'prolex' ); ?></span>
					<a class="epbd-credit__btn epbd-credit__btn--primary" href="<?php echo esc_url( $shop_url ); ?>">🛒 <?php esc_html_e( 'শপিং শুরু করুন', 'prolex' ); ?></a>
				</div>
			<?php endif; ?>
		</div>

	</div>
	<style>
	.epbd-credit{margin:18px 0;display:flex;flex-direction:column;gap:22px}
	.epbd-credit h4{margin:0 0 14px;font-size:1.05rem;color:var(--color-text);font-weight:700}
	.epbd-credit h4 small{color:var(--color-text-muted);font-weight:500}
	.epbd-credit__hero{display:grid;grid-template-columns:1.4fr 1fr;gap:0;border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--color-border);background:oklch(1 0 0 / 0.04);backdrop-filter:blur(10px)}
	.epbd-credit__hero-main{padding:26px 28px;background:var(--gradient-brand);color:#fff;position:relative;overflow:hidden}
	.epbd-credit__hero-main::before{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at top right,oklch(1 0 0 / 0.18),transparent 60%);pointer-events:none}
	.epbd-credit__hero-main>*{position:relative}
	.epbd-credit__label{margin:0;opacity:.92;font-size:.92rem;font-weight:600;letter-spacing:.02em}
	.epbd-credit__balance{margin:6px 0 10px;font-size:2.4rem;font-weight:800;letter-spacing:-.02em;line-height:1.1}
	.epbd-credit__hint{font-size:.88rem;opacity:.92;line-height:1.65;margin:0 0 16px;max-width:380px}
	.epbd-credit__cta{display:flex;gap:10px;flex-wrap:wrap}
	.epbd-credit__btn{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;border-radius:var(--radius-full);font-weight:600;font-size:.9rem;text-decoration:none;transition:transform .18s,filter .18s}
	.epbd-credit__btn--primary{background:#fff;color:var(--color-primary)!important}
	.epbd-credit__btn--ghost{background:oklch(1 0 0 / 0.18);color:#fff!important;border:1px solid oklch(1 0 0 / 0.32)}
	.epbd-credit__btn:hover{transform:translateY(-1px);filter:brightness(1.05);text-decoration:none}
	.epbd-credit__stats{display:flex;flex-direction:column;justify-content:center;padding:20px 24px;gap:14px}
	.epbd-credit__stat{display:flex;justify-content:space-between;align-items:baseline;gap:10px;padding-bottom:12px;border-bottom:1px dashed var(--color-border)}
	.epbd-credit__stat:last-child{border-bottom:0;padding-bottom:0}
	.epbd-credit__stat-label{font-size:.85rem;color:var(--color-text-muted)}
	.epbd-credit__stat-val{font-size:1.05rem;font-weight:700;color:var(--color-text)}
	.epbd-credit__stat-val.pos{color:#22c55e}
	.epbd-credit__stat-val.neg{color:#f87171}
	.epbd-credit__earn{padding:22px 24px;border:1px solid var(--color-border);border-radius:var(--radius-lg);background:oklch(1 0 0 / 0.03);backdrop-filter:blur(8px)}
	.epbd-credit__earn-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
	.epbd-credit__earn-card{display:flex;flex-direction:column;gap:4px;padding:14px;background:oklch(1 0 0 / 0.04);border:1px solid var(--color-border);border-radius:var(--radius-md);transition:border-color .2s,transform .2s}
	.epbd-credit__earn-card:hover{border-color:var(--color-primary);transform:translateY(-2px)}
	.epbd-credit__earn-ico{font-size:1.4rem}
	.epbd-credit__earn-card strong{color:var(--color-text);font-size:.95rem}
	.epbd-credit__earn-card span:last-child{color:var(--color-text-muted);font-size:.85rem;line-height:1.55}
	.epbd-credit__earn-foot{margin:14px 0 0;font-size:.88rem;color:var(--color-text-muted);text-align:center}
	.epbd-credit__earn-foot a{color:var(--color-primary);font-weight:600}
	.epbd-credit__ledger{padding:22px 24px;border:1px solid var(--color-border);border-radius:var(--radius-lg);background:oklch(1 0 0 / 0.03);backdrop-filter:blur(8px)}
	.epbd-credit__table-wrap{overflow-x:auto;border:1px solid var(--color-border);border-radius:var(--radius-md)}
	.epbd-credit__table{width:100%;border-collapse:collapse;font-size:.92rem;min-width:560px}
	.epbd-credit__table th,.epbd-credit__table td{padding:11px 14px;text-align:left;border-bottom:1px solid var(--color-border)}
	.epbd-credit__table th{background:oklch(1 0 0 / 0.04);color:var(--color-text-muted);font-weight:600;font-size:.8rem;text-transform:uppercase;letter-spacing:.06em}
	.epbd-credit__table tbody tr:last-child td{border-bottom:0}
	.epbd-credit__table tbody tr:hover{background:oklch(1 0 0 / 0.03)}
	.epbd-credit__table td.num{text-align:right;font-weight:700;font-variant-numeric:tabular-nums}
	.epbd-credit__table td.num.pos{color:#22c55e}
	.epbd-credit__table td.num.neg{color:#f87171}
	.epbd-credit__table code{background:oklch(1 0 0 / 0.06);padding:2px 7px;border-radius:5px;font-size:.82em;color:var(--color-text-muted)}
	.epbd-credit__badge{display:inline-block;padding:2px 8px;border-radius:999px;font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin-right:6px}
	.epbd-credit__badge.pos{background:oklch(0.7 0.18 150 / 0.18);color:#22c55e;border:1px solid oklch(0.7 0.18 150 / 0.32)}
	.epbd-credit__badge.neg{background:oklch(0.65 0.2 25 / 0.18);color:#f87171;border:1px solid oklch(0.65 0.2 25 / 0.32)}
	.epbd-credit__empty{display:flex;flex-direction:column;align-items:center;gap:8px;padding:28px;text-align:center;background:oklch(1 0 0 / 0.04);border:1px dashed var(--color-border);border-radius:var(--radius-md)}
	.epbd-credit__empty-ico{font-size:2.2rem}
	.epbd-credit__empty strong{color:var(--color-text);font-size:1rem}
	.epbd-credit__empty span{color:var(--color-text-muted);font-size:.88rem;max-width:380px}
	.epbd-credit__empty .epbd-credit__btn{margin-top:8px}
	@media (max-width:720px){
		.epbd-credit__hero{grid-template-columns:1fr}
		.epbd-credit__balance{font-size:2rem}
	}
	</style>
	<?php
	return ob_get_clean();
} );

/* =================================================================
 * 4) Auto-inject credit option on checkout page
 * ================================================================= */

add_action( 'wp_footer', function () {
	if ( ! is_user_logged_in() ) return;
	$slug = trim( (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH ), '/' );
	if ( $slug !== 'checkout' ) return;
	$bal = prolex_credit_get_balance( get_current_user_id() );
	if ( $bal <= 0 ) return;
	$lbl = sprintf( __( '%s store credit ব্যবহার করুন', 'prolex' ), prolex_credit_format( $bal ) );
	?>
	<style>
	.epbd-credit-opt{margin:12px 0;padding:14px 16px;border:1px dashed color-mix(in oklab,var(--prolex-primary,#2563eb) 45%, #e2e8f0);background:color-mix(in oklab,var(--prolex-primary,#2563eb) 5%, #fff);border-radius:12px;display:flex;gap:10px;align-items:center;font-size:.95rem;color:#0f172a}
	.epbd-credit-opt input{transform:scale(1.15);accent-color:var(--prolex-primary,#2563eb)}
	.epbd-credit-opt strong{color:var(--prolex-primary,#2563eb)}
	</style>
	<script>
	(function(){
		document.addEventListener('DOMContentLoaded', function(){
			var form = document.querySelector('form[method="post"]');
			if (!form) return;
			// Only inject in forms that contain cart_json hidden input
			if (!form.querySelector('input[name="cart_json"]')) return;
			if (form.querySelector('input[name="use_credit"]')) return;
			var wrap = document.createElement('label');
			wrap.className = 'epbd-credit-opt';
			wrap.innerHTML = '<input type="checkbox" name="use_credit" value="1"> <span><strong><?php echo esc_js( $lbl ); ?></strong> — চেকবক্স দিলে অর্ডার থেকে স্বয়ংক্রিয়ভাবে কাটা হবে।</span>';
			// Insert before submit button if found, else append
			var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
			if (submitBtn && submitBtn.parentNode) {
				submitBtn.parentNode.insertBefore(wrap, submitBtn);
			} else {
				form.appendChild(wrap);
			}
		});
	})();
	</script>
	<?php
}, 30 );

/* =================================================================
 * 5) Admin: Users list column
 * ================================================================= */

add_filter( 'manage_users_columns', function ( $cols ) {
	$cols['epbd_credit'] = __( 'Store Credit', 'prolex' );
	return $cols;
} );

add_filter( 'manage_users_custom_column', function ( $out, $col, $user_id ) {
	if ( $col !== 'epbd_credit' ) return $out;
	$bal = prolex_credit_get_balance( $user_id );
	$url = admin_url( 'tools.php?page=epbd-store-credit&user_id=' . (int) $user_id );
	$cls = $bal > 0 ? 'color:#15803d;font-weight:700' : 'color:#64748b';
	return sprintf( '<a href="%s" style="%s">%s</a>', esc_url( $url ), esc_attr( $cls ), esc_html( prolex_credit_format( $bal ) ) );
}, 10, 3 );

/* =================================================================
 * 6) Admin: Tools → Themes Plugin Store Credit
 * ================================================================= */

add_action( 'admin_menu', function () {
	add_management_page(
		__( 'Themes Plugin Store Credit', 'prolex' ),
		__( 'Themes Plugin Store Credit', 'prolex' ),
		'manage_options',
		'epbd-store-credit',
		'prolex_credit_admin_render'
	);
} );

if ( ! function_exists( 'prolex_credit_admin_render' ) ) {
	function prolex_credit_admin_render() {
		if ( ! current_user_can( 'manage_options' ) ) return;

		// Adjust submission
		if ( isset( $_POST['epbd_credit_adjust'] ) && check_admin_referer( 'epbd_credit_adjust' ) ) {
			$uid    = (int) ( $_POST['user_id']    ?? 0 );
			$amt    = (float) ( $_POST['amount']   ?? 0 );
			$mode   = sanitize_key( $_POST['mode'] ?? 'add' );
			$reason = sanitize_text_field( wp_unslash( $_POST['reason'] ?? '' ) );
			$ref    = sanitize_text_field( wp_unslash( $_POST['ref']    ?? '' ) );
			if ( $uid && $amt > 0 ) {
				$signed = ( $mode === 'deduct' ) ? -1 * $amt : $amt;
				prolex_credit_add_entry( $uid, $signed, $reason, $ref );
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( '%s credit %s করা হয়েছে।', 'prolex' ), prolex_credit_format( abs( $amt ) ), $mode === 'deduct' ? __( 'কাটা', 'prolex' ) : __( 'যোগ', 'prolex' ) ) ) . '</p></div>';
			}
		}

		$selected_uid = (int) ( $_GET['user_id'] ?? ( $_POST['user_id'] ?? 0 ) );
		$search       = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );

		echo '<div class="wrap"><h1>' . esc_html__( 'Themes Plugin Store Credit', 'prolex' ) . '</h1>';
		echo '<p>' . esc_html__( 'প্রতি গ্রাহকের জন্য ledger-ভিত্তিক store credit ব্যবস্থা। যোগ করলে চেকআউটে স্বয়ংক্রিয়ভাবে apply অপশন দেখাবে।', 'prolex' ) . '</p>';

		// Search
		echo '<form method="get" style="margin:14px 0"><input type="hidden" name="page" value="epbd-store-credit">';
		echo '<input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'ইমেইল / নাম দিয়ে গ্রাহক খুঁজুন', 'prolex' ) . '" class="regular-text"> ';
		echo '<button class="button">' . esc_html__( 'Search', 'prolex' ) . '</button></form>';

		if ( $search && ! $selected_uid ) {
			$users = get_users( array( 'search' => '*' . esc_attr( $search ) . '*', 'search_columns' => array( 'user_email', 'user_login', 'display_name' ), 'number' => 20 ) );
			if ( $users ) {
				echo '<table class="widefat striped"><thead><tr><th>Name</th><th>Email</th><th>Credit</th><th></th></tr></thead><tbody>';
				foreach ( $users as $u ) {
					$b = prolex_credit_get_balance( $u->ID );
					echo '<tr><td>' . esc_html( $u->display_name ) . '</td><td>' . esc_html( $u->user_email ) . '</td><td><strong>' . esc_html( prolex_credit_format( $b ) ) . '</strong></td>';
					echo '<td><a class="button button-primary" href="' . esc_url( add_query_arg( array( 'page' => 'epbd-store-credit', 'user_id' => $u->ID ) , admin_url( 'tools.php' ) ) ) . '">' . esc_html__( 'Manage', 'prolex' ) . '</a></td></tr>';
				}
				echo '</tbody></table>';
			} else {
				echo '<p><em>' . esc_html__( 'কোনো গ্রাহক পাওয়া যায়নি।', 'prolex' ) . '</em></p>';
			}
		}

		if ( $selected_uid ) {
			$u = get_userdata( $selected_uid );
			if ( ! $u ) { echo '<p>User not found.</p></div>'; return; }
			$bal    = prolex_credit_get_balance( $selected_uid );
			$ledger = prolex_credit_get_ledger( $selected_uid );

			echo '<h2>' . esc_html( $u->display_name ) . ' <small style="font-weight:400;color:#64748b">(' . esc_html( $u->user_email ) . ')</small></h2>';
			echo '<p style="font-size:1.5rem;margin:0 0 14px"><strong>Balance: <span style="color:' . ( $bal > 0 ? '#15803d' : '#64748b' ) . '">' . esc_html( prolex_credit_format( $bal ) ) . '</span></strong></p>';

			echo '<form method="post" style="background:#fff;border:1px solid #ccd0d4;padding:16px;margin:14px 0;max-width:640px">';
			wp_nonce_field( 'epbd_credit_adjust' );
			echo '<input type="hidden" name="user_id" value="' . (int) $selected_uid . '">';
			echo '<h3 style="margin-top:0">' . esc_html__( 'Credit যোগ / কাটা', 'prolex' ) . '</h3>';
			echo '<table class="form-table"><tbody>';
			echo '<tr><th>Mode</th><td><label><input type="radio" name="mode" value="add" checked> ' . esc_html__( 'যোগ করুন', 'prolex' ) . '</label> &nbsp; <label><input type="radio" name="mode" value="deduct"> ' . esc_html__( 'কাটুন', 'prolex' ) . '</label></td></tr>';
			echo '<tr><th>Amount (৳)</th><td><input type="number" name="amount" step="0.01" min="0.01" class="regular-text" required></td></tr>';
			echo '<tr><th>Reason</th><td><input type="text" name="reason" class="regular-text" placeholder="' . esc_attr__( 'যেমন: Order #123 cancellation refund', 'prolex' ) . '" required></td></tr>';
			echo '<tr><th>Reference</th><td><input type="text" name="ref" class="regular-text" placeholder="optional"></td></tr>';
			echo '</tbody></table>';
			echo '<button type="submit" name="epbd_credit_adjust" value="1" class="button button-primary">' . esc_html__( 'Save entry', 'prolex' ) . '</button>';
			echo '</form>';

			echo '<h3>' . esc_html__( 'Ledger', 'prolex' ) . '</h3>';
			if ( ! empty( $ledger ) ) {
				echo '<table class="widefat striped"><thead><tr><th>Date</th><th>Reason</th><th>Ref</th><th>Admin</th><th>Amount</th></tr></thead><tbody>';
				foreach ( array_reverse( $ledger ) as $e ) {
					$amt = (float) ( $e['amount'] ?? 0 );
					$adm = (int) ( $e['admin_id'] ?? 0 );
					$au  = $adm ? get_userdata( $adm ) : null;
					echo '<tr>';
					echo '<td>' . esc_html( date_i18n( 'Y-m-d H:i', (int) ( $e['ts'] ?? 0 ) ) ) . '</td>';
					echo '<td>' . esc_html( $e['reason'] ?? '' ) . '</td>';
					echo '<td>' . esc_html( $e['ref'] ?? '' ) . '</td>';
					echo '<td>' . esc_html( $au ? $au->display_name : '—' ) . '</td>';
					echo '<td style="color:' . ( $amt >= 0 ? '#15803d' : '#b91c1c' ) . ';font-weight:700">' . esc_html( ( $amt >= 0 ? '+' : '' ) . prolex_credit_format( $amt ) ) . '</td>';
					echo '</tr>';
				}
				echo '</tbody></table>';
			} else {
				echo '<p><em>' . esc_html__( 'কোনো লেনদেন নেই।', 'prolex' ) . '</em></p>';
			}
		}

		echo '</div>';
	}
}
