<?php
/**
 * Support widgets — Floating WhatsApp button + Tawk.to live chat placeholder + Ticket link.
 * All values driven by Customizer (Appearance → Customize → Contact Page → Support widgets).
 *
 * @package Prolex
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Helpers ---------- */
if ( ! function_exists( 'prolex_ticket_url' ) ) {
	function prolex_ticket_url() {
		$default = trailingslashit( home_url( '/account/' ) ) . '?tab=support';
		$url     = trim( (string) get_theme_mod( 'prolex_ticket_url', $default ) );
		return $url ? $url : $default;
	}
}

/* ---------- Customizer ---------- */
add_action( 'customize_register', function ( $wp_customize ) {
	$fields = array(
		'prolex_fab_wa_enabled' => array(
			'label'   => __( 'Floating WhatsApp button দেখাও', 'prolex' ),
			'type'    => 'checkbox',
			'default' => 1,
			'sanitize'=> 'prolex_sanitize_checkbox',
		),
		'prolex_fab_wa_message' => array(
			'label'   => __( 'WhatsApp prefilled message', 'prolex' ),
			'type'    => 'textarea',
			'default' => 'হ্যালো! আমি themesplugin.net থেকে যোগাযোগ করছি।',
			'sanitize'=> 'sanitize_textarea_field',
		),
		'prolex_tawk_id' => array(
			'label'      => __( 'Tawk.to Property/Widget ID', 'prolex' ),
			'description'=> __( 'ফরম্যাট: PROPERTY_ID/WIDGET_ID (যেমন 6512abc.../1h9xxxxxxx)। খালি রাখলে Tawk.to লোড হবে না।', 'prolex' ),
			'type'       => 'text',
			'default'    => '',
			'sanitize'   => 'sanitize_text_field',
		),
		'prolex_ticket_url' => array(
			'label'      => __( 'Support Ticket URL', 'prolex' ),
			'description'=> __( 'ডিফল্ট: /account/?tab=support', 'prolex' ),
			'type'       => 'url',
			'default'    => trailingslashit( home_url( '/account/' ) ) . '?tab=support',
			'sanitize'   => 'esc_url_raw',
		),
	);
	foreach ( $fields as $id => $f ) {
		$wp_customize->add_setting( $id, array(
			'default'           => $f['default'],
			'sanitize_callback' => $f['sanitize'],
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( $id, array(
			'label'       => $f['label'],
			'description' => isset( $f['description'] ) ? $f['description'] : '',
			'section'     => 'prolex_contact',
			'type'        => $f['type'],
		) );
	}
}, 30 );

if ( ! function_exists( 'prolex_sanitize_checkbox' ) ) {
	function prolex_sanitize_checkbox( $v ) { return ! empty( $v ) ? 1 : 0; }
}

/* ---------- Floating WhatsApp FAB ---------- */
add_action( 'wp_footer', function () {
	if ( ! get_theme_mod( 'prolex_fab_wa_enabled', 1 ) ) return;
	$wa = trim( (string) get_theme_mod( 'prolex_footer_whatsapp', 'https://wa.me/8801919052411' ) );
	if ( ! $wa ) return;
	$msg = trim( (string) get_theme_mod( 'prolex_fab_wa_message', 'হ্যালো! আমি themesplugin.net থেকে যোগাযোগ করছি।' ) );
	if ( $msg ) {
		$sep = ( strpos( $wa, '?' ) !== false ) ? '&' : '?';
		$wa .= $sep . 'text=' . rawurlencode( $msg );
	}
	$ticket = prolex_ticket_url();
	?>
	<div class="ph-fab" data-pp-fab>
		<a class="ph-fab__btn ph-fab__btn--ticket" href="<?php echo esc_url( $ticket ); ?>" aria-label="<?php esc_attr_e( 'Support Ticket', 'prolex' ); ?>" title="<?php esc_attr_e( 'সাপোর্ট টিকিট', 'prolex' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="22" height="22"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
		</a>
		<a class="ph-fab__btn ph-fab__btn--wa" href="<?php echo esc_url( $wa ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'WhatsApp চ্যাট', 'prolex' ); ?>" title="<?php esc_attr_e( 'WhatsApp-এ মেসেজ পাঠান', 'prolex' ); ?>">
			<svg viewBox="0 0 24 24" fill="currentColor" width="26" height="26"><path d="M20.5 3.5A11.9 11.9 0 0 0 12 0C5.4 0 .1 5.3.1 11.9c0 2.1.6 4.1 1.6 5.9L0 24l6.4-1.7a11.9 11.9 0 0 0 5.6 1.4c6.6 0 11.9-5.3 11.9-11.9 0-3.2-1.2-6.1-3.4-8.3zM12 21.5c-1.8 0-3.6-.5-5.1-1.4l-.4-.2-3.8 1 1-3.7-.2-.4a9.5 9.5 0 0 1-1.5-5C2 6.5 6.5 2 12 2s10 4.5 10 9.9c0 5.5-4.5 9.6-10 9.6zm5.5-7.2c-.3-.2-1.8-.9-2.1-1-.3-.1-.5-.2-.7.2s-.8 1-.9 1.2c-.2.2-.3.2-.6.1-.3-.2-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.5-.6c.2-.2.2-.3.3-.5.1-.2.1-.4 0-.6l-.7-1.7c-.2-.4-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.2.2-.9.9-.9 2.2s1 2.6 1.1 2.8c.2.2 2 3 4.9 4.2.7.3 1.2.5 1.6.6.7.2 1.3.2 1.8.1.5-.1 1.7-.7 1.9-1.4.2-.7.2-1.3.2-1.4-.1-.2-.3-.2-.5-.4z"/></svg>
			<span class="ph-fab__pulse" aria-hidden="true"></span>
		</a>
	</div>
	<style>
	.ph-fab{position:fixed;left:18px;bottom:18px;z-index:9998;display:flex;flex-direction:column;gap:10px;align-items:center}
	.ph-fab__btn{display:inline-flex;align-items:center;justify-content:center;width:54px;height:54px;border-radius:50%;color:#fff;box-shadow:0 10px 24px rgba(0,0,0,.18);transition:transform .15s ease, box-shadow .15s ease;position:relative;text-decoration:none}
	.ph-fab__btn:hover{transform:translateY(-2px);box-shadow:0 14px 28px rgba(0,0,0,.24)}
	.ph-fab__btn--wa{background:#25d366}
	.ph-fab__btn--ticket{background:#2563eb;width:46px;height:46px}
	.ph-fab__pulse{position:absolute;inset:0;border-radius:50%;border:2px solid #25d366;animation:phFabPulse 1.8s ease-out infinite;pointer-events:none}
	@keyframes phFabPulse{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.55);opacity:0}}
	@media(max-width:480px){.ph-fab{left:12px;bottom:12px}}
	@media print{.ph-fab{display:none!important}}
	/* Nudge above floating cart if present */
	body:has(.ph-floating-cart) .ph-fab{bottom:90px}
	</style>
	<?php
}, 99 );

/* ---------- Tawk.to placeholder (loads only if ID set) ---------- */
add_action( 'wp_footer', function () {
	$id = trim( (string) get_theme_mod( 'prolex_tawk_id', '' ) );
	if ( ! $id || ! preg_match( '#^[A-Za-z0-9]+/[A-Za-z0-9]+$#', $id ) ) return;
	?>
	<!-- Tawk.to Live Chat -->
	<script>
	var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();
	(function(){
		var s1=document.createElement("script"),s0=document.getElementsByTagName("script")[0];
		s1.async=true;
		s1.src='https://embed.tawk.to/<?php echo esc_js( $id ); ?>';
		s1.charset='UTF-8';
		s1.setAttribute('crossorigin','*');
		s0.parentNode.insertBefore(s1,s0);
	})();
	</script>
	<?php
}, 100 );