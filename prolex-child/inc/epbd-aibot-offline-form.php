<?php
/**
 * EPBD AI Bot — Offline Form & Live Presence API (v1.7.53)
 * ─────────────────────────────────────────────────────────
 * 1. REST: GET  /wp-json/epbd/v1/presence
 *      → live JSON status (state, online, label) so the chatbot can
 *        keep its "Online / Busy / Offline" pill HONEST without a
 *        page reload. Polled by the frontend every 60s.
 * 2. REST: POST /wp-json/epbd/v1/offline-message
 *      → "Leave us a message, we'll get back" form. Stored in
 *        option `epbd_offline_messages` (capped at 500 rows),
 *        emailed to admin@themesplugin.net, with built-in spam
 *        guard (honeypot + 4s minimum dwell + 5/min/IP throttle).
 * 3. Admin: Dashboard → "📥 Offline Messages" lists collected
 *      submissions and exposes a CSV export.
 *
 * The frontend (assets/js/aibot-offline-form.js) injects the form
 * into #tp-aibot-panel whenever presence.state !== 'ONLINE', and
 * keeps the masthead `.epbd-presence-status` (or any element marked
 * with [data-epbd-presence]) in sync with the live API result.
 *
 * @package prolex-child
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ───────────────────────── REST: presence ───────────────────────── */

add_action( 'rest_api_init', function () {
	register_rest_route( 'epbd/v1', '/presence', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			$st = function_exists( 'prolex_child_compute_presence_state' )
				? prolex_child_compute_presence_state()
				: array( 'state' => 'ONLINE', 'online' => true, 'label' => 'অনলাইন', 'tz' => 'UTC' );
			$st['server_ts'] = time();
			$st['version']   = defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '0';
			$res = new WP_REST_Response( $st, 200 );
			// 30s edge cache — fresh enough, cheap on the origin.
			$res->header( 'Cache-Control', 'public, max-age=30, s-maxage=30' );
			return $res;
		},
	) );

	register_rest_route( 'epbd/v1', '/offline-message', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'epbd_aibot_offline_message_submit',
		'args'                => array(
			'name'    => array( 'type' => 'string', 'required' => true ),
			'contact' => array( 'type' => 'string', 'required' => true ),
			'message' => array( 'type' => 'string', 'required' => true ),
			'hp'      => array( 'type' => 'string', 'required' => false ),
			'dwell'   => array( 'type' => 'integer', 'required' => false ),
		),
	) );
} );

if ( ! function_exists( 'epbd_aibot_offline_message_submit' ) ) {
	function epbd_aibot_offline_message_submit( WP_REST_Request $req ) {
		$name    = trim( wp_strip_all_tags( (string) $req->get_param( 'name' ) ) );
		$contact = trim( wp_strip_all_tags( (string) $req->get_param( 'contact' ) ) );
		$message = trim( wp_strip_all_tags( (string) $req->get_param( 'message' ) ) );
		$hp      = (string) $req->get_param( 'hp' );
		$dwell   = (int) $req->get_param( 'dwell' );

		// 1) Honeypot — bots fill hidden fields.
		if ( $hp !== '' ) {
			return new WP_REST_Response( array( 'ok' => true, 'queued' => true ), 200 );
		}
		// 2) Dwell guard — humans take >4s to type a real message.
		if ( $dwell > 0 && $dwell < 4000 ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'too_fast' ), 429 );
		}
		// 3) Basic validation.
		if ( $name === '' || mb_strlen( $name ) > 80 ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'name_invalid' ), 400 );
		}
		if ( $contact === '' || mb_strlen( $contact ) > 120 ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'contact_invalid' ), 400 );
		}
		if ( $message === '' || mb_strlen( $message ) < 4 || mb_strlen( $message ) > 2000 ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'message_invalid' ), 400 );
		}

		// 4) Per-IP throttle: 5 submissions / minute.
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? preg_replace( '/[^0-9a-f\.\:]/i', '', $_SERVER['REMOTE_ADDR'] ) : '0';
		$tk = 'epbd_offline_thr_' . md5( $ip );
		$ct = (int) get_transient( $tk );
		if ( $ct >= 5 ) {
			return new WP_REST_Response( array( 'ok' => false, 'error' => 'rate_limited' ), 429 );
		}
		set_transient( $tk, $ct + 1, 60 );

		// 5) Persist.
		$entry = array(
			'id'      => wp_generate_uuid4(),
			'time'    => current_time( 'mysql' ),
			'name'    => $name,
			'contact' => $contact,
			'message' => $message,
			'ip'      => $ip,
			'ua'      => isset( $_SERVER['HTTP_USER_AGENT'] ) ? mb_substr( wp_strip_all_tags( (string) $_SERVER['HTTP_USER_AGENT'] ), 0, 240 ) : '',
			'ref'     => isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( $_SERVER['HTTP_REFERER'] ) : '',
			'state'   => function_exists( 'prolex_child_compute_presence_state' ) ? prolex_child_compute_presence_state()['state'] : '',
		);
		$all = get_option( 'epbd_offline_messages', array() );
		if ( ! is_array( $all ) ) { $all = array(); }
		array_unshift( $all, $entry );
		if ( count( $all ) > 500 ) { $all = array_slice( $all, 0, 500 ); }
		update_option( 'epbd_offline_messages', $all, false );

		// 6) Notify admin.
		$to = apply_filters( 'epbd_offline_message_to', 'admin@themesplugin.net' );
		$subj = sprintf( '[%s] Offline message from %s', wp_specialchars_decode( get_bloginfo( 'name' ) ), $name );
		$body = "New offline message via chatbot\n"
		      . "-------------------------------\n"
		      . "Name:    {$name}\n"
		      . "Contact: {$contact}\n"
		      . "State:   {$entry['state']}\n"
		      . "Time:    {$entry['time']} (site)\n"
		      . "Referer: {$entry['ref']}\n"
		      . "IP:      {$ip}\n"
		      . "UA:      {$entry['ua']}\n\n"
		      . "Message:\n{$message}\n";
		wp_mail( $to, $subj, $body );

		return new WP_REST_Response( array(
			'ok'       => true,
			'queued'   => true,
			'eta'      => __( 'আমরা শীঘ্রই আপনার সাথে যোগাযোগ করব। ধন্যবাদ!', 'prolex-child' ),
			'id'       => $entry['id'],
		), 200 );
	}
}

/* ───────────────────────── Frontend assets ──────────────────────── */

add_action( 'wp_enqueue_scripts', function () {
	if ( is_admin() ) { return; }
	$ver = defined( 'PROLEX_CHILD_VERSION' ) ? PROLEX_CHILD_VERSION : '1.7.53';
	wp_enqueue_script(
		'epbd-aibot-offline-form',
		get_stylesheet_directory_uri() . '/assets/js/aibot-offline-form.js',
		array(),
		$ver,
		true
	);
	$st = function_exists( 'prolex_child_compute_presence_state' )
		? prolex_child_compute_presence_state()
		: array( 'state' => 'ONLINE', 'online' => true, 'label' => '' );
	wp_localize_script( 'epbd-aibot-offline-form', 'EPBD_AIBOT_OFFLINE', array(
		'rest_presence' => esc_url_raw( rest_url( 'epbd/v1/presence' ) ),
		'rest_submit'   => esc_url_raw( rest_url( 'epbd/v1/offline-message' ) ),
		'poll_ms'       => 60000,
		'initial'       => $st,
		'i18n'          => array(
			'heading'      => __( '📩 মেসেজ দিন, আমরা ফিরে যোগাযোগ করব', 'prolex-child' ),
			'sub'          => __( 'আমরা এখন সরাসরি অনলাইনে নেই, তবে আপনার মেসেজ পেলে দ্রুত উত্তর দেব।', 'prolex-child' ),
			'name'         => __( 'আপনার নাম', 'prolex-child' ),
			'contact'      => __( 'ফোন/হোয়াটসঅ্যাপ/ইমেইল', 'prolex-child' ),
			'message'      => __( 'আপনার প্রশ্ন বা অর্ডার ডিটেইলস লিখুন…', 'prolex-child' ),
			'send'         => __( 'মেসেজ পাঠান', 'prolex-child' ),
			'sending'      => __( 'পাঠানো হচ্ছে…', 'prolex-child' ),
			'ok'           => __( '✅ ধন্যবাদ! আমরা শীঘ্রই আপনার সাথে যোগাযোগ করব।', 'prolex-child' ),
			'err_generic'  => __( '⚠️ পাঠাতে সমস্যা হয়েছে। আবার চেষ্টা করুন।', 'prolex-child' ),
			'err_validate' => __( '⚠️ নাম, যোগাযোগ ও মেসেজ — তিনটিই দরকার।', 'prolex-child' ),
		),
	) );
} );

/* ─────────────────────────── Admin inbox ────────────────────────── */

add_action( 'admin_menu', function () {
	add_menu_page(
		__( 'Offline Messages', 'prolex-child' ),
		__( '📥 Offline Messages', 'prolex-child' ),
		'manage_options',
		'epbd-offline-messages',
		'epbd_offline_messages_render',
		'dashicons-email-alt',
		58
	);
} );

if ( ! function_exists( 'epbd_offline_messages_render' ) ) {
	function epbd_offline_messages_render() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		// CSV export
		if ( isset( $_GET['export'] ) && check_admin_referer( 'epbd_offline_export' ) ) {
			$all = (array) get_option( 'epbd_offline_messages', array() );
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="offline-messages-' . date( 'Ymd-His' ) . '.csv"' );
			$out = fopen( 'php://output', 'w' );
			fputcsv( $out, array( 'time', 'name', 'contact', 'message', 'state', 'ip', 'ref' ) );
			foreach ( $all as $r ) {
				fputcsv( $out, array(
					$r['time'] ?? '', $r['name'] ?? '', $r['contact'] ?? '',
					$r['message'] ?? '', $r['state'] ?? '', $r['ip'] ?? '', $r['ref'] ?? ''
				) );
			}
			fclose( $out );
			exit;
		}
		// Clear
		if ( isset( $_POST['epbd_clear'] ) && check_admin_referer( 'epbd_offline_clear' ) ) {
			update_option( 'epbd_offline_messages', array(), false );
			echo '<div class="notice notice-success"><p>Cleared.</p></div>';
		}
		$all = (array) get_option( 'epbd_offline_messages', array() );
		echo '<div class="wrap"><h1>📥 Offline Messages <span style="font-size:13px;color:#666;">(' . count( $all ) . ')</span></h1>';
		$export_url = wp_nonce_url( admin_url( 'admin.php?page=epbd-offline-messages&export=1' ), 'epbd_offline_export' );
		echo '<p><a class="button button-primary" href="' . esc_url( $export_url ) . '">⬇ Export CSV</a> ';
		echo '<form method="post" style="display:inline-block;margin-left:8px;" onsubmit="return confirm(\'Clear all?\');">';
		wp_nonce_field( 'epbd_offline_clear' );
		echo '<button class="button" name="epbd_clear" value="1">🗑 Clear all</button></form></p>';
		if ( ! $all ) { echo '<p><em>No messages yet.</em></p></div>'; return; }
		echo '<table class="widefat striped"><thead><tr><th>Time</th><th>Name</th><th>Contact</th><th>Message</th><th>State</th><th>Ref</th></tr></thead><tbody>';
		foreach ( $all as $r ) {
			echo '<tr>';
			echo '<td>' . esc_html( $r['time'] ?? '' ) . '</td>';
			echo '<td>' . esc_html( $r['name'] ?? '' ) . '</td>';
			echo '<td><code>' . esc_html( $r['contact'] ?? '' ) . '</code></td>';
			echo '<td style="max-width:380px;">' . esc_html( $r['message'] ?? '' ) . '</td>';
			echo '<td>' . esc_html( $r['state'] ?? '' ) . '</td>';
			echo '<td><a href="' . esc_url( $r['ref'] ?? '#' ) . '" target="_blank">link</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table></div>';
	}
}
