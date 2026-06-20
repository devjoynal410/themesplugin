<?php
/**
 * EPBD Founder Presence — Dynamic Status (v1.7.51)
 * ─────────────────────────────────────────────────────────────────────
 * The masthead presence card used to render a static line
 *   "এখন অনলাইন · উত্তর ~১ মিনিট"
 * which damages trust if a user pings outside business hours and waits
 * for an hour. This module filters
 * `theme_mod_prolex_header_presence_status` to return an HONEST,
 * time-aware string computed from the Asia/Dhaka clock and a
 * configurable business-hours window.
 *
 * States (default window 8 AM – 10 PM, Friday weekly off):
 *   ONLINE   → "🟢 এখন অনলাইন · উত্তর ১–৫ মিনিটে"
 *   BUSY     → "🟡 ব্যস্ত · উত্তর ১–২ ঘণ্টায়"  (within hours but heavy load)
 *   SLEEPING → "🌙 অফলাইন · সকাল ৮টায় ফিরছি"
 *   WEEKEND  → "📅 শুক্রবার সাপ্তাহিক বন্ধ · শনিবার সকালে উত্তর"
 *
 * Owner overrides:
 *   - Set a custom string in Customizer → "Masthead presence status"
 *     and the dynamic override stays out of the way (we only replace
 *     the literal default).
 *   - Toggle "Dynamic presence status" off entirely in Customizer →
 *     "👤 Founder Presence (Dynamic)".
 *
 * @package prolex-child
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'prolex_child_presence_settings' ) ) {
	function prolex_child_presence_settings() {
		return array(
			'enabled'    => (int) get_theme_mod( 'prolex_child_presence_dynamic', 1 ),
			'hour_start' => max( 0, min( 23, (int) get_theme_mod( 'prolex_child_presence_hour_start', 8 ) ) ),
			'hour_end'   => max( 0, min( 23, (int) get_theme_mod( 'prolex_child_presence_hour_end', 22 ) ) ),
			// Comma list of three-letter English weekday codes the founder is fully off.
			// Default: Friday (Bangladesh weekly holiday).
			'weekly_off' => (string) get_theme_mod( 'prolex_child_presence_weekly_off', 'Fri' ),
			// Optional "busy band" within hours — last 60 min before close shows BUSY.
			'busy_tail'  => max( 0, min( 240, (int) get_theme_mod( 'prolex_child_presence_busy_tail_minutes', 60 ) ) ),
		);
	}
}

if ( ! function_exists( 'prolex_child_compute_presence_status' ) ) {
	function prolex_child_compute_presence_status() {
		$st = prolex_child_compute_presence_state();
		return $st['label'];
	}
}

if ( ! function_exists( 'prolex_child_compute_presence_state' ) ) {
	/**
	 * Machine-readable presence — used by the REST endpoint and the
	 * offline-form JS so the chatbot can react in real time without
	 * requiring a page reload.
	 *
	 * @return array { state: ONLINE|BUSY|SLEEPING|WEEKEND, online: bool,
	 *                 label: string, next_open: ?string, tz: string }
	 */
	function prolex_child_compute_presence_state() {
		$s = prolex_child_presence_settings();
		try { $tz = new DateTimeZone( 'Asia/Dhaka' ); } catch ( Exception $e ) { $tz = null; }
		if ( ! $tz ) {
			return array(
				'state'  => 'ONLINE',
				'online' => true,
				'label'  => 'এখন অনলাইন · উত্তর কয়েক মিনিটে',
				'tz'     => 'UTC',
			);
		}
		$now = new DateTime( 'now', $tz );

		$off_codes  = array_filter( array_map( 'trim', explode( ',', $s['weekly_off'] ) ) );
		$today_code = $now->format( 'D' );
		if ( in_array( $today_code, $off_codes, true ) ) {
			return array(
				'state'  => 'WEEKEND',
				'online' => false,
				'label'  => '📅 ' . __( 'শুক্রবার সাপ্তাহিক বন্ধ · শনিবার সকালে উত্তর', 'prolex-child' ),
				'tz'     => 'Asia/Dhaka',
			);
		}

		$cur           = (int) $now->format( 'G' );
		$min           = (int) $now->format( 'i' );
		$cur_minutes   = $cur * 60 + $min;
		$start_minutes = $s['hour_start'] * 60;
		$end_minutes   = $s['hour_end']   * 60;

		if ( $cur_minutes < $start_minutes || $cur_minutes >= $end_minutes ) {
			$hr_bn = prolex_child_presence_bn_hour( $s['hour_start'] );
			return array(
				'state'  => 'SLEEPING',
				'online' => false,
				'label'  => '🌙 ' . sprintf( __( 'অফলাইন · সকাল %sটায় ফিরছি', 'prolex-child' ), $hr_bn ),
				'tz'     => 'Asia/Dhaka',
			);
		}

		if ( $s['busy_tail'] > 0 && ( $end_minutes - $cur_minutes ) <= $s['busy_tail'] ) {
			return array(
				'state'  => 'BUSY',
				'online' => true,
				'label'  => '🟡 ' . __( 'ব্যস্ত · উত্তর ১–২ ঘণ্টায়', 'prolex-child' ),
				'tz'     => 'Asia/Dhaka',
			);
		}

		return array(
			'state'  => 'ONLINE',
			'online' => true,
			'label'  => '🟢 ' . __( 'এখন অনলাইন · উত্তর ১–৫ মিনিটে', 'prolex-child' ),
			'tz'     => 'Asia/Dhaka',
		);
	}
}

if ( ! function_exists( 'prolex_child_presence_bn_hour' ) ) {
	/** Convert 0–23 hour to Bangla numeral. */
	function prolex_child_presence_bn_hour( $h ) {
		$h = (int) $h;
		$display = $h === 0 ? 12 : ( $h > 12 ? $h - 12 : $h );
		$map = array( '0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯' );
		return strtr( (string) $display, $map );
	}
}

/**
 * Filter the masthead presence string. We only override the literal
 * theme default — any custom string typed by the site owner is left
 * untouched. Toggle in Customizer can disable the dynamic system.
 */
add_filter( 'theme_mod_prolex_header_presence_status', function ( $value ) {
	$s = prolex_child_presence_settings();
	if ( ! $s['enabled'] ) { return $value; }
	$default_literal = 'এখন অনলাইন · উত্তর ~১ মিনিট';
	if ( $value && $value !== $default_literal ) { return $value; }
	return prolex_child_compute_presence_status();
}, 20, 1 );

/**
 * Customizer controls. Section sits under the existing "Header presence"
 * panel for discoverability.
 */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'prolex_child_presence_dynamic', array(
		'title'    => __( '👤 Founder Presence (Dynamic)', 'prolex-child' ),
		'priority' => 26,
	) );

	$ctrl = function ( $id, $args ) use ( $wp_customize ) {
		$wp_customize->add_setting( $id, array(
			'default'           => isset( $args['default'] ) ? $args['default'] : '',
			'sanitize_callback' => isset( $args['sanitize'] ) ? $args['sanitize'] : 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( $id, array(
			'label'       => $args['label'],
			'description' => isset( $args['description'] ) ? $args['description'] : '',
			'section'     => 'prolex_child_presence_dynamic',
			'type'        => isset( $args['type'] ) ? $args['type'] : 'text',
			'input_attrs' => isset( $args['input_attrs'] ) ? $args['input_attrs'] : array(),
		) );
	};

	$ctrl( 'prolex_child_presence_dynamic', array(
		'label'       => __( 'Enable dynamic presence status', 'prolex-child' ),
		'description' => __( 'বন্ধ থাকলে masthead-এ পুরোনো static "এখন অনলাইন · উত্তর ~১ মিনিট" দেখাবে। চালু থাকলে ঢাকা সময় ও business hours দেখে honest status compute হয়।', 'prolex-child' ),
		'type'        => 'checkbox',
		'default'     => 1,
		'sanitize'    => function ( $v ) { return $v ? 1 : 0; },
	) );
	$ctrl( 'prolex_child_presence_hour_start', array(
		'label'       => __( 'Business hours — start (0–23, Asia/Dhaka)', 'prolex-child' ),
		'description' => __( 'এই ঘন্টার আগে status "অফলাইন" দেখাবে।', 'prolex-child' ),
		'type'        => 'number',
		'default'     => 8,
		'input_attrs' => array( 'min' => 0, 'max' => 23, 'step' => 1 ),
		'sanitize'    => 'absint',
	) );
	$ctrl( 'prolex_child_presence_hour_end', array(
		'label'       => __( 'Business hours — end (0–23, Asia/Dhaka)', 'prolex-child' ),
		'description' => __( 'এই ঘন্টায় বা পরে status "অফলাইন" দেখাবে।', 'prolex-child' ),
		'type'        => 'number',
		'default'     => 22,
		'input_attrs' => array( 'min' => 0, 'max' => 23, 'step' => 1 ),
		'sanitize'    => 'absint',
	) );
	$ctrl( 'prolex_child_presence_busy_tail_minutes', array(
		'label'       => __( 'Show "Busy" in last N minutes before close', 'prolex-child' ),
		'description' => __( '0 দিলে "Busy" state বন্ধ। ডিফল্ট 60 (শেষ ১ ঘন্টায় busy দেখাবে)।', 'prolex-child' ),
		'type'        => 'number',
		'default'     => 60,
		'input_attrs' => array( 'min' => 0, 'max' => 240, 'step' => 5 ),
		'sanitize'    => 'absint',
	) );
	$ctrl( 'prolex_child_presence_weekly_off', array(
		'label'       => __( 'Weekly off days (comma list: Mon,Tue,Wed,Thu,Fri,Sat,Sun)', 'prolex-child' ),
		'description' => __( 'Default: Fri (বাংলাদেশের সাপ্তাহিক ছুটি)।', 'prolex-child' ),
		'type'        => 'text',
		'default'     => 'Fri',
	) );
}, 30 );
