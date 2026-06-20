<?php
/**
 * Prolex — Internal Linking module (v3.10.25)
 *
 * Builds SEO-friendly internal link equity across the site:
 *  1. Contextual auto-linker — scans the_content() and wraps the FIRST
 *     occurrence of each mapped keyword in an <a href="..."> to a relevant
 *     internal URL. Skips text inside <a>/<code>/<pre>/<script>/<style> and
 *     all headings (<h1>..<h6>). Respects per-post link budget.
 *  2. Related products — appended to single prolex_product content
 *     (same product_cat first, then recent fill).
 *  3. Related guides — appended to single post content (same category).
 *  4. Popular pages footer block — sitewide internal link equity strip
 *     rendered just above the footer credits.
 *
 * Everything is toggleable from Appearance → Customize → "EPBD Internal Linking".
 * Keyword map auto-builds from published products + key pages; user-defined
 * lines (one "keyword | url" per line) merge on top.
 *
 * SEO rules baked in:
 *   - Anchor text = actual page/product title (descriptive, not "click here").
 *   - Only first occurrence per keyword per post (no over-optimisation).
 *   - Internal links emit rel="" (default follow) — link equity flows.
 *   - Self-links (current URL) are skipped automatically.
 *   - title attribute mirrors the target page title for accessibility + UX.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------------- Customizer ---------------- */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_panel( 'prolex_il_panel', array(
		'title'    => __( 'EPBD Internal Linking', 'prolex' ),
		'priority' => 165,
	) );
	$wp_customize->add_section( 'prolex_il_section', array(
		'title' => __( 'Internal Linking Settings', 'prolex' ),
		'panel' => 'prolex_il_panel',
	) );

	$fields = array(
		'prolex_il_enable'        => array( 'Enable internal linking module', 1, 'checkbox' ),
		'prolex_il_autolink'      => array( 'Contextual auto-link in content', 1, 'checkbox' ),
		'prolex_il_related_prod'  => array( 'Show related products on single product', 1, 'checkbox' ),
		'prolex_il_related_post'  => array( 'Show related guides on single post', 1, 'checkbox' ),
		'prolex_il_footer_block'  => array( 'Show popular-pages footer block', 1, 'checkbox' ),
		'prolex_il_max_links'     => array( 'Max contextual links per post', 5, 'number' ),
		'prolex_il_extra_map'     => array( 'Extra keyword → URL map (one per line, "keyword | https://...")', '', 'textarea' ),
	);
	foreach ( $fields as $id => $cfg ) {
		list( $label, $default, $type ) = $cfg;
		$wp_customize->add_setting( $id, array(
			'default'           => $default,
			'sanitize_callback' => $type === 'textarea' ? 'wp_kses_post' : ( $type === 'number' ? 'absint' : function ( $v ) { return $v ? 1 : 0; } ),
		) );
		$wp_customize->add_control( $id, array(
			'label'   => $label,
			'section' => 'prolex_il_section',
			'type'    => $type,
		) );
	}
}, 50 );

/* ---------------- Keyword → URL map ---------------- */
if ( ! function_exists( 'prolex_il_get_map' ) ) {
function prolex_il_get_map() {
	$cache = wp_cache_get( 'prolex_il_map', 'prolex' );
	if ( is_array( $cache ) ) { return $cache; }

	$map = array();

	/* Key pages */
	$key_pages = array(
		'shop', 'plugins', 'themes', 'services', 'blog', 'contact', 'about', 'pricing',
	);
	foreach ( $key_pages as $slug ) {
		$p = get_page_by_path( $slug );
		if ( $p && $p->post_status === 'publish' ) {
			$map[ mb_strtolower( $p->post_title ) ] = array( 'url' => get_permalink( $p ), 'title' => $p->post_title );
		}
	}

	/* Published products — title as keyword */
	$q = new WP_Query( array(
		'post_type'      => 'prolex_product',
		'posts_per_page' => 80,
		'post_status'    => 'publish',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	foreach ( $q->posts as $pid ) {
		$t = get_the_title( $pid );
		if ( $t === '' ) { continue; }
		$map[ mb_strtolower( $t ) ] = array( 'url' => get_permalink( $pid ), 'title' => $t );
	}

	/* User-defined overrides from Customizer textarea */
	$extra = trim( (string) get_theme_mod( 'prolex_il_extra_map', '' ) );
	if ( $extra !== '' ) {
		foreach ( preg_split( '/\r\n|\r|\n/', $extra ) as $line ) {
			$line = trim( wp_strip_all_tags( $line ) );
			if ( $line === '' || strpos( $line, '|' ) === false ) { continue; }
			list( $kw, $url ) = array_map( 'trim', explode( '|', $line, 2 ) );
			if ( $kw === '' || $url === '' ) { continue; }
			$map[ mb_strtolower( $kw ) ] = array( 'url' => esc_url_raw( $url ), 'title' => $kw );
		}
	}

	/* Longest keyword first so multi-word phrases win over substrings */
	uksort( $map, function ( $a, $b ) { return mb_strlen( $b ) - mb_strlen( $a ); } );

	wp_cache_set( 'prolex_il_map', $map, 'prolex', 600 );
	return $map;
}
}

/* Invalidate cache when products/pages change */
add_action( 'save_post', function () { wp_cache_delete( 'prolex_il_map', 'prolex' ); } );

/* ---------------- 1) Contextual auto-linker ---------------- */
add_filter( 'the_content', function ( $html ) {
	if ( is_admin() || is_feed() || ! is_singular() ) { return $html; }
	if ( ! get_theme_mod( 'prolex_il_enable', 1 ) || ! get_theme_mod( 'prolex_il_autolink', 1 ) ) { return $html; }
	if ( empty( $html ) ) { return $html; }

	$max         = max( 1, (int) get_theme_mod( 'prolex_il_max_links', 5 ) );
	$current_url = get_permalink();
	$map         = prolex_il_get_map();
	if ( empty( $map ) ) { return $html; }

	/* Protect zones the linker MUST NOT touch */
	$placeholders = array();
	$counter      = 0;
	$protect_re   = '#(<a\b[^>]*>.*?</a>|<h[1-6]\b[^>]*>.*?</h[1-6]>|<(?:code|pre|script|style|textarea)\b[^>]*>.*?</(?:code|pre|script|style|textarea)>)#is';
	$html = preg_replace_callback( $protect_re, function ( $m ) use ( &$placeholders, &$counter ) {
		$key                  = '%%PROLEXIL' . ( $counter++ ) . '%%';
		$placeholders[ $key ] = $m[0];
		return $key;
	}, $html );

	$inserted = 0;
	foreach ( $map as $kw => $info ) {
		if ( $inserted >= $max ) { break; }
		if ( mb_strlen( $kw ) < 3 ) { continue; }
		if ( $info['url'] === $current_url ) { continue; }
		/* Word-ish boundary on either side; Bengali-safe because we use lookarounds on
		 * <, >, whitespace, punctuation rather than \b which doesn't match Bengali. */
		$re   = '/(?<![\w>\/])(' . preg_quote( $kw, '/' ) . ')(?![\w<])/iu';
		$done = false;
		$html = preg_replace_callback( $re, function ( $m ) use ( $info, &$done ) {
			if ( $done ) { return $m[0]; }
			$done = true;
			$href = esc_url( $info['url'] );
			$ttl  = esc_attr( $info['title'] );
			return '<a href="' . $href . '" title="' . $ttl . '" class="prolex-il-link" data-epbd-il="1">' . $m[0] . '</a>';
		}, $html, 1 );
		if ( $done ) { $inserted++; }
	}

	/* Restore protected zones */
	if ( $placeholders ) {
		$html = strtr( $html, $placeholders );
	}

	return $html;
}, 20 );

/* ---------------- 2) Related products ---------------- */
add_filter( 'the_content', function ( $html ) {
	if ( ! is_singular( 'prolex_product' ) || is_admin() ) { return $html; }
	if ( ! get_theme_mod( 'prolex_il_enable', 1 ) || ! get_theme_mod( 'prolex_il_related_prod', 1 ) ) { return $html; }
	// The single product template already renders a dedicated, theme-styled
	// "সম্পর্কিত প্রোডাক্ট" carousel (template-parts/product-carousel) below the
	// content. Skip this lightweight duplicate to avoid two stacked sections
	// and the broken light-card look inside the dark product page.
	return $html;

	$cur  = get_the_ID();
	$cats = wp_get_post_terms( $cur, 'product_cat', array( 'fields' => 'ids' ) );

	$args = array(
		'post_type'      => 'prolex_product',
		'posts_per_page' => 4,
		'post__not_in'   => array( $cur ),
		'post_status'    => 'publish',
		'no_found_rows'  => true,
		'orderby'        => 'rand',
	);
	if ( ! empty( $cats ) ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $cats ) );
	}
	$q = new WP_Query( $args );
	if ( ! $q->have_posts() ) { return $html; }

	ob_start();
	echo '<section class="prolex-il-related prolex-il-related--products" aria-labelledby="prolexILRP">';
	echo '<h2 id="prolexILRP" class="prolex-il-related__title">সম্পর্কিত প্রোডাক্ট</h2>';
	echo '<div class="prolex-il-related__grid">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$t = get_the_title();
		$u = get_permalink();
		$img = get_the_post_thumbnail( get_the_ID(), 'medium', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $t ) );
		echo '<a class="prolex-il-card" href="' . esc_url( $u ) . '" title="' . esc_attr( $t ) . '">';
		if ( $img ) { echo '<span class="prolex-il-card__img">' . $img . '</span>'; }
		echo '<span class="prolex-il-card__title">' . esc_html( $t ) . '</span>';
		echo '</a>';
	}
	wp_reset_postdata();
	echo '</div></section>';
	return $html . ob_get_clean();
}, 30 );

/* ---------------- 3) Related guides (blog) ---------------- */
add_filter( 'the_content', function ( $html ) {
	if ( ! is_singular( 'post' ) || is_admin() ) { return $html; }
	if ( ! get_theme_mod( 'prolex_il_enable', 1 ) || ! get_theme_mod( 'prolex_il_related_post', 1 ) ) { return $html; }

	$cur  = get_the_ID();
	$cats = wp_get_post_categories( $cur );
	$args = array(
		'posts_per_page' => 3,
		'post__not_in'   => array( $cur ),
		'post_status'    => 'publish',
		'no_found_rows'  => true,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( ! empty( $cats ) ) { $args['category__in'] = $cats; }
	$q = new WP_Query( $args );
	if ( ! $q->have_posts() ) { return $html; }

	ob_start();
	echo '<section class="prolex-il-related prolex-il-related--posts" aria-labelledby="prolexILRG">';
	echo '<h2 id="prolexILRG" class="prolex-il-related__title">আরও পড়ুন</h2>';
	echo '<ul class="prolex-il-related__list">';
	while ( $q->have_posts() ) {
		$q->the_post();
		echo '<li><a href="' . esc_url( get_permalink() ) . '" title="' . esc_attr( get_the_title() ) . '">' . esc_html( get_the_title() ) . '</a></li>';
	}
	wp_reset_postdata();
	echo '</ul></section>';
	return $html . ob_get_clean();
}, 30 );

/* ---------------- 4) Popular pages footer block (sitewide) ---------------- */
add_action( 'wp_footer', function () {
	if ( is_admin() || is_feed() ) { return; }
	// Popular pages footer block disabled per site owner request.
	return;
	if ( ! get_theme_mod( 'prolex_il_enable', 1 ) || ! get_theme_mod( 'prolex_il_footer_block', 0 ) ) { return; }
	$map = prolex_il_get_map();
	if ( empty( $map ) ) { return; }
	/* Pick up to 8 highest-value internal links (key pages first, then a few products) */
	$picked = array();
	$cur    = get_permalink();
	foreach ( $map as $kw => $info ) {
		if ( count( $picked ) >= 8 ) { break; }
		if ( $info['url'] === $cur ) { continue; }
		$picked[] = $info;
	}
	if ( empty( $picked ) ) { return; }
	echo '<nav class="prolex-il-footer-block" aria-label="' . esc_attr__( 'Popular pages', 'prolex' ) . '"><div class="prolex-il-footer-block__inner"><strong class="prolex-il-footer-block__title">জনপ্রিয় পেইজ:</strong><ul>';
	foreach ( $picked as $info ) {
		echo '<li><a href="' . esc_url( $info['url'] ) . '" title="' . esc_attr( $info['title'] ) . '">' . esc_html( $info['title'] ) . '</a></li>';
	}
	echo '</ul></div></nav>';
}, 80 );

/* ---------------- Styles ---------------- */
add_action( 'wp_head', function () {
	if ( ! get_theme_mod( 'prolex_il_enable', 1 ) ) { return; }
	?>
	<style id="prolex-il-css">
	.prolex-il-link{color:#3b82f6;border-bottom:1px dotted rgba(59,130,246,.45);text-decoration:none}
	.prolex-il-link:hover{color:#2563eb;border-bottom-style:solid}
	.prolex-il-related{margin:48px 0 16px;padding:24px;border:1px solid #e5e7eb;border-radius:14px;background:#f8fafc}
	.prolex-il-related__title{margin:0 0 16px;font-size:1.25rem;font-weight:700;color:#0f172a}
	.prolex-il-related__grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(180px,1fr))}
	.prolex-il-card{display:flex;flex-direction:column;gap:8px;padding:10px;background:#fff;border:1px solid #e5e7eb;border-radius:10px;text-decoration:none;color:#0f172a;transition:transform .15s ease,box-shadow .15s ease}
	.prolex-il-card:hover{transform:translateY(-2px);box-shadow:0 8px 20px -8px rgba(15,23,42,.18)}
	.prolex-il-card__img img{width:100%;height:auto;border-radius:6px;display:block}
	.prolex-il-card__title{font-size:.92rem;font-weight:600;line-height:1.4}
	.prolex-il-related__list{margin:0;padding-left:18px}
	.prolex-il-related__list li{margin:6px 0}
	.prolex-il-related__list a{color:#1d4ed8;text-decoration:none;font-weight:500}
	.prolex-il-related__list a:hover{text-decoration:underline}
	.prolex-il-footer-block{border-top:1px solid rgba(255,255,255,.08);padding:16px 0;background:rgba(15,23,42,.4)}
	.prolex-il-footer-block__inner{max-width:1200px;margin:0 auto;padding:0 16px;display:flex;align-items:center;flex-wrap:wrap;gap:10px 18px;font-size:.85rem;color:#cbd5e1}
	.prolex-il-footer-block__title{color:#e2e8f0;margin-right:4px}
	.prolex-il-footer-block ul{display:flex;flex-wrap:wrap;gap:8px 16px;list-style:none;padding:0;margin:0}
	.prolex-il-footer-block a{color:#93c5fd;text-decoration:none}
	.prolex-il-footer-block a:hover{color:#fff;text-decoration:underline}
	</style>
	<?php
}, 50 );
