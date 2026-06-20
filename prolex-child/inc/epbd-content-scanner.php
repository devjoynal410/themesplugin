<?php
/**
 * EPBD Hardcoded Content Scanner
 * Tools → Hardcoded Content Scan
 *
 * @package prolex-child
 * @since   1.7.73
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	add_management_page(
		__( 'Hardcoded Content Scan', 'prolex-child' ),
		__( 'Hardcoded Content Scan', 'prolex-child' ),
		'manage_options',
		'epbd-content-scan',
		'epbd_content_scan_render'
	);
} );

function epbd_content_scan_patterns() {
	return array(
		'email'    => '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',
		'phone_bd' => '/(?:\+?880|8801|01)[0-9]{8,10}/',
		'whatsapp' => '/wa\.me\/[0-9]+/i',
		'domain'   => '/themesplugin\.net/i',
	);
}

/** Helpers for building admin deep-links. */
function epbd_scan_settings_url( $tab = 'brand' ) {
	return admin_url( 'themes.php?page=prolex-child-settings&tab=' . rawurlencode( $tab ) );
}
function epbd_scan_customizer_url( $control = '' ) {
	$args = array();
	if ( $control ) { $args['autofocus[control]'] = $control; }
	return add_query_arg( $args, admin_url( 'customize.php' ) );
}

/**
 * Map: setting key  =>  [ 'label' => admin breadcrumb, 'url' => deep link ]
 */
function epbd_content_scan_admin_map() {
	return array(
		// Header / brand
		'prolex_whatsapp_number'   => array( 'label' => 'Customize → Home Hero (WhatsApp)',        'url' => epbd_scan_customizer_url( 'prolex_whatsapp_number' ) ),
		'prolex_whatsapp'          => array( 'label' => 'EPBD Settings → Brand & Header (WhatsApp)', 'url' => epbd_scan_settings_url( 'header' ) ),
		'prolex_contact_email'     => array( 'label' => 'EPBD Settings → Brand & Header (Email)',    'url' => epbd_scan_settings_url( 'header' ) ),
		'header_email'             => array( 'label' => 'EPBD Settings → Header (Email)',            'url' => epbd_scan_settings_url( 'header' ) ),
		'header_whatsapp'          => array( 'label' => 'EPBD Settings → Header (WhatsApp)',         'url' => epbd_scan_settings_url( 'header' ) ),
		'header_phone'             => array( 'label' => 'EPBD Settings → Header (Phone)',            'url' => epbd_scan_settings_url( 'header' ) ),
		// Footer
		'footer_office_address'    => array( 'label' => 'EPBD Settings → Footer (Office address)',   'url' => epbd_scan_settings_url( 'footer' ) ),
		'footer_office_hours'      => array( 'label' => 'EPBD Settings → Footer (Office hours)',     'url' => epbd_scan_settings_url( 'footer' ) ),
		// Hero / CTAs
		'cta_url'                  => array( 'label' => 'Customize → Home Hero (Primary CTA URL)',   'url' => epbd_scan_customizer_url( 'cta_url' ) ),
		'cta2_url'                 => array( 'label' => 'Customize → Home Hero (Secondary CTA URL)', 'url' => epbd_scan_customizer_url( 'cta2_url' ) ),
		'hero_title'               => array( 'label' => 'Customize → Home Hero (Title)',             'url' => epbd_scan_customizer_url( 'hero_title' ) ),
		'hero_subtitle'            => array( 'label' => 'Customize → Home Hero (Subtitle)',          'url' => epbd_scan_customizer_url( 'hero_subtitle' ) ),
	);
}

/** Best-effort fallback URL based on the key prefix. */
function epbd_scan_guess_url( $key ) {
	if ( ! $key ) { return ''; }
	if ( strpos( $key, 'header_' ) === 0 || strpos( $key, 'brand_' ) === 0 || strpos( $key, 'logo_' ) === 0 ) {
		return epbd_scan_settings_url( 'header' );
	}
	if ( strpos( $key, 'footer_' ) === 0 ) {
		return epbd_scan_settings_url( 'footer' );
	}
	if ( strpos( $key, 'legal_' ) === 0 ) {
		return epbd_scan_settings_url( 'legal' );
	}
	if ( strpos( $key, 'color_' ) === 0 || strpos( $key, 'card_' ) === 0 ) {
		return epbd_scan_settings_url( 'colors' );
	}
	if ( strpos( $key, 'whyus_' ) === 0 ) {
		return epbd_scan_settings_url( 'whyus' );
	}
	if ( strpos( $key, 'hero_' ) === 0 || strpos( $key, 'cta' ) === 0 ) {
		return epbd_scan_customizer_url( $key );
	}
	// Generic: try Customizer with the key as control id.
	return epbd_scan_customizer_url( $key );
}

function epbd_content_scan_classify( $line ) {
	$trim = ltrim( $line );
	if ( strpos( $trim, '//' ) === 0 || strpos( $trim, '*' ) === 0 || strpos( $trim, '#' ) === 0 ) {
		return array( 'kind' => 'comment', 'key' => '' );
	}
	if ( preg_match( '/(get_theme_mod|get_option|prolex_child_get|get_post_meta)\(\s*[\'"]([a-zA-Z0-9_]+)[\'"]/', $line, $m ) ) {
		return array( 'kind' => 'dynamic_default', 'key' => $m[2] );
	}
	if ( preg_match( '/placeholder\s*=\s*["\']/', $line ) ) {
		return array( 'kind' => 'placeholder', 'key' => '' );
	}
	if ( preg_match( '/[\'"]([a-z_]+)[\'"]\s*=>\s*[\'"]/', $line, $m ) ) {
		return array( 'kind' => 'settings_default', 'key' => $m[1] );
	}
	return array( 'kind' => 'HARDCODED', 'key' => '' );
}

function epbd_content_scan_dir( $dir, $label ) {
	$hits = array();
	if ( ! is_dir( $dir ) ) { return $hits; }
	$patterns = epbd_content_scan_patterns();
	$rii = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $rii as $file ) {
		if ( ! $file->isFile() ) { continue; }
		$path = $file->getPathname();
		if ( substr( $path, -4 ) !== '.php' ) { continue; }
		if ( strpos( $path, '/languages/' ) !== false || strpos( $path, '/node_modules/' ) !== false ) { continue; }
		$lines = @file( $path );
		if ( ! $lines ) { continue; }
		foreach ( $lines as $i => $line ) {
			foreach ( $patterns as $pname => $rx ) {
				if ( preg_match( $rx, $line, $mm ) ) {
					$c = epbd_content_scan_classify( $line );
					$hits[] = array(
						'theme'   => $label,
						'file'    => str_replace( $dir . '/', '', $path ),
						'line'    => $i + 1,
						'pattern' => $pname,
						'match'   => $mm[0],
						'snippet' => trim( $line ),
						'kind'    => $c['kind'],
						'key'     => $c['key'],
					);
					break;
				}
			}
		}
	}
	return $hits;
}

/** Resolve admin label + url for a row. */
function epbd_scan_resolve_target( $h ) {
	$map  = epbd_content_scan_admin_map();
	$kind = $h['kind'];
	$key  = $h['key'];

	if ( $key && isset( $map[ $key ] ) ) {
		return array( 'label' => $map[ $key ]['label'], 'url' => $map[ $key ]['url'] );
	}

	if ( $kind === 'HARDCODED' ) {
		return array( 'label' => '⚠️ No dynamic key — convert to get_theme_mod()', 'url' => epbd_scan_settings_url( 'brand' ) );
	}
	if ( $kind === 'placeholder' ) {
		return array( 'label' => 'Admin form placeholder (visual hint only)', 'url' => '' );
	}
	if ( $kind === 'comment' ) {
		return array( 'label' => 'Source comment — no runtime effect', 'url' => '' );
	}

	// Dynamic / settings default with a key we don't know explicitly.
	$url = epbd_scan_guess_url( $key );
	$lbl = $key ? sprintf( 'EPBD Settings / Customizer (key: %s)', $key ) : 'EPBD Settings';
	return array( 'label' => $lbl, 'url' => $url );
}

function epbd_content_scan_render() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }

	$run = isset( $_POST['epbd_scan_run'] ) && check_admin_referer( 'epbd_scan_run' );
	echo '<div class="wrap"><h1>🔍 ' . esc_html__( 'Hardcoded Content Scan', 'prolex-child' ) . '</h1>';
	echo '<p>' . esc_html__( 'Parent + child theme-এর সব PHP ফাইল scan করে email, phone, WhatsApp, domain hardcoded আছে কিনা দেখাবে এবং প্রতিটির admin edit location জানাবে — সাথে "Go to setting" button দিয়ে এক ক্লিকে edit page এ যেতে পারবেন।', 'prolex-child' ) . '</p>';

	echo '<form method="post" style="margin:16px 0">';
	wp_nonce_field( 'epbd_scan_run' );
	echo '<button type="submit" name="epbd_scan_run" value="1" class="button button-primary button-hero">▶ ' . esc_html__( 'Run Scan Now', 'prolex-child' ) . '</button>';
	echo '</form>';

	if ( ! $run ) { echo '</div>'; return; }

	$t0 = microtime( true );
	$hits = array_merge(
		epbd_content_scan_dir( get_template_directory(), 'parent' ),
		epbd_content_scan_dir( get_stylesheet_directory(), 'child' )
	);
	$elapsed = round( ( microtime( true ) - $t0 ) * 1000 );

	$buckets = array( 'HARDCODED' => array(), 'dynamic_default' => array(), 'settings_default' => array(), 'placeholder' => array(), 'comment' => array() );
	foreach ( $hits as $h ) { $buckets[ $h['kind'] ][] = $h; }

	$total     = count( $hits );
	$hardcoded = count( $buckets['HARDCODED'] );
	$dynamic   = count( $buckets['dynamic_default'] ) + count( $buckets['settings_default'] );
	$status_bg = $hardcoded === 0 ? '#d1fae5' : '#fee2e2';
	$status    = $hardcoded === 0 ? '✅ PASS — No real hardcoded business content' : '❌ FAIL — ' . $hardcoded . ' real hardcoded value(s) found';

	echo '<div style="background:' . esc_attr( $status_bg ) . ';padding:14px 18px;border-radius:8px;margin:12px 0;font-size:15px;font-weight:600">' . esc_html( $status ) . '</div>';
	echo '<p><strong>' . esc_html__( 'Summary:', 'prolex-child' ) . '</strong> ' . sprintf(
		/* translators: 1: total, 2: hardcoded, 3: dynamic, 4: ms */
		esc_html__( 'Total %1$d hits — %2$d hardcoded, %3$d dynamic defaults (admin-editable). Scan time: %4$dms.', 'prolex-child' ),
		$total, $hardcoded, $dynamic, $elapsed
	) . '</p>';

	$sections = array(
		'HARDCODED'        => array( '❌ Real Hardcoded (action required)', '#fee2e2' ),
		'settings_default' => array( '⚙️ Settings Registry Defaults (admin-editable)', '#fef3c7' ),
		'dynamic_default'  => array( '✅ Dynamic Defaults via get_theme_mod() / get_option()', '#d1fae5' ),
		'placeholder'      => array( '📝 Form Placeholders', '#e0e7ff' ),
		'comment'          => array( '💬 Comments (informational only)', '#f3f4f6' ),
	);

	foreach ( $sections as $kind => $meta ) {
		$rows = $buckets[ $kind ];
		echo '<h2 style="margin-top:28px;padding:10px 14px;background:' . esc_attr( $meta[1] ) . ';border-radius:6px">' . esc_html( $meta[0] ) . ' <span style="font-weight:400">(' . count( $rows ) . ')</span></h2>';
		if ( empty( $rows ) ) {
			echo '<p style="color:#6b7280"><em>' . esc_html__( 'None found.', 'prolex-child' ) . '</em></p>';
			continue;
		}
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Theme', 'prolex-child' ) . '</th>';
		echo '<th>' . esc_html__( 'File', 'prolex-child' ) . '</th>';
		echo '<th>' . esc_html__( 'Line', 'prolex-child' ) . '</th>';
		echo '<th>' . esc_html__( 'Match', 'prolex-child' ) . '</th>';
		echo '<th>' . esc_html__( 'Snippet', 'prolex-child' ) . '</th>';
		echo '<th>' . esc_html__( 'Admin Edit Location', 'prolex-child' ) . '</th>';
		echo '<th>' . esc_html__( 'Action', 'prolex-child' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $rows as $h ) {
			$t = epbd_scan_resolve_target( $h );
			echo '<tr>';
			echo '<td><code>' . esc_html( $h['theme'] ) . '</code></td>';
			echo '<td><code>' . esc_html( $h['file'] ) . '</code></td>';
			echo '<td>' . (int) $h['line'] . '</td>';
			echo '<td><code>' . esc_html( $h['match'] ) . '</code></td>';
			echo '<td style="font-family:monospace;font-size:12px;max-width:380px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' . esc_html( $h['snippet'] ) . '</td>';
			echo '<td>' . esc_html( $t['label'] ) . '</td>';
			echo '<td>';
			if ( ! empty( $t['url'] ) ) {
				printf(
					'<a class="button button-small button-primary" href="%s" target="_blank" rel="noopener">⚙️ %s</a>',
					esc_url( $t['url'] ),
					esc_html__( 'Go to setting', 'prolex-child' )
				);
			} else {
				echo '<span style="color:#9ca3af">—</span>';
			}
			echo '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}
