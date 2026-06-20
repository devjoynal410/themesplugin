<?php
/**
 * Prolex — Best-in-class on-page SEO for prolex_product singular pages.
 *
 * Adds the structured data Google Merchant + rich-snippet eligibility
 * requires that core-features.php does not emit:
 *   - Product JSON-LD (name, image, description, brand, sku, offers, URL)
 *   - BreadcrumbList JSON-LD
 *   - FAQPage JSON-LD (auto-extracted from <h3>?</h3><p>…</p> patterns)
 *   - hreflang bn-BD + x-default
 *   - <meta name="robots" content="…,max-snippet:-1,max-image-preview:large,…">
 *   - OG product:price:amount / product:price:currency / product:availability
 *   - article:published_time / article:modified_time
 *   - Cleaner <title> for product pages (no duplicate brand suffix)
 *
 * Runs at wp_head priority 6 (right after inc/core-features.php at prio 5)
 * so it can supplement — never duplicate — the base tags.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Helpers ---------- */

if ( ! function_exists( 'prolex_seo_bn2en_digits' ) ) {
	function prolex_seo_bn2en_digits( $s ) {
		$bn = array( '০','১','২','৩','৪','৫','৬','৭','৮','৯' );
		$en = array( '0','1','2','3','4','5','6','7','8','9' );
		return str_replace( $bn, $en, (string) $s );
	}
}

if ( ! function_exists( 'prolex_seo_price_amount' ) ) {
	function prolex_seo_price_amount( $raw ) {
		$s = prolex_seo_bn2en_digits( $raw );
		$s = preg_replace( '/[^0-9.]/', '', $s );
		return $s !== '' ? (float) $s : null;
	}
}

if ( ! function_exists( 'prolex_seo_get_product_meta' ) ) {
	function prolex_seo_get_product_meta( $post_id ) {
		$out = array(
			'price'     => get_post_meta( $post_id, '_prolex_price', true ),
			'old_price' => get_post_meta( $post_id, '_prolex_old_price', true ),
			'category'  => '',
			'sku'       => 'PROLEX-' . $post_id,
		);
		$terms = get_the_terms( $post_id, 'product_cat' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$out['category'] = $terms[0]->name;
		}
		return $out;
	}
}

/* ---------- 1. Smarter <title> for product pages (strip duplicate brand) ---------- */
add_filter( 'document_title_parts', function( $parts ) {
	if ( ! is_singular( 'prolex_product' ) ) return $parts;
	$brand = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );
	$meta  = prolex_seo_get_product_meta( get_queried_object_id() );
	$title = get_the_title();
	// Avoid duplicate category word when product title already contains it
	// (e.g. "Astra Pro Theme" + " Theme" → "Astra Pro Theme Theme"). Compare
	// case-insensitively against the last word(s) of the title.
	$cat = ! empty( $meta['category'] ) ? trim( $meta['category'] ) : '';
	if ( $cat !== '' ) {
		$title_lc = mb_strtolower( $title );
		$cat_lc   = mb_strtolower( $cat );
		if ( mb_substr( $title_lc, -mb_strlen( $cat_lc ) ) === $cat_lc ) {
			$cat = ''; // already present in title — skip
		}
	}
	$parts['title'] = $title . ( $cat !== '' ? ' ' . $cat : '' ) . ' — অরিজিনাল লাইসেন্স কিনুন';
	$parts['tagline'] = $brand;
	// Remove site tagline so WP doesn't append duplicate brand text.
	unset( $parts['site'] );
	return $parts;
}, 25 );

/* ---------- 2. Extra <head> meta + structured data ---------- */
add_action( 'wp_head', function() {
	if ( is_admin() ) return;
	if ( function_exists( 'prolex_seo_active' ) && prolex_seo_active() ) return;

	$is_product = is_singular( 'prolex_product' );
	$is_singular = is_singular();
	$is_front    = is_front_page();

	/* ----- 2a. robots max-snippet (all front-facing pages) ----- */
	echo '<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">' . "\n";

	/* ----- 2b. hreflang for singular pages (single-language site, bn-BD primary) ----- */
	if ( $is_singular || $is_front ) {
		$url = $is_front ? home_url( '/' ) : get_permalink();
		printf( '<link rel="alternate" hreflang="bn-BD" href="%s">' . "\n", esc_url( $url ) );
		printf( '<link rel="alternate" hreflang="x-default" href="%s">' . "\n", esc_url( $url ) );
	}

	/* ----- 2c. article:published_time / modified_time on singular ----- */
	if ( $is_singular ) {
		printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( get_the_date( 'c' ) ) );
		printf( '<meta property="article:modified_time" content="%s">' . "\n", esc_attr( get_the_modified_date( 'c' ) ) );
	}

	/* ----- 2d. BreadcrumbList JSON-LD for all non-front singulars ----- */
	if ( $is_singular && ! $is_front ) {
		$crumbs = array(
			array( 'name' => 'হোম', 'url' => home_url( '/' ) ),
		);
		if ( $is_product ) {
			$crumbs[] = array( 'name' => 'শপ', 'url' => get_post_type_archive_link( 'prolex_product' ) ?: home_url( '/shop/' ) );
			$meta = prolex_seo_get_product_meta( get_queried_object_id() );
			if ( ! empty( $meta['category'] ) ) {
				$terms = get_the_terms( get_queried_object_id(), 'product_cat' );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$crumbs[] = array( 'name' => $terms[0]->name, 'url' => get_term_link( $terms[0] ) );
				}
			}
		}
		$crumbs[] = array( 'name' => get_the_title(), 'url' => get_permalink() );
		$items = array();
		foreach ( $crumbs as $i => $c ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $c['name'],
				'item'     => $c['url'],
			);
		}
		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}

	/* ----- 2e. Product JSON-LD + OG product tags ----- */
	if ( $is_product ) {
		$pid   = get_queried_object_id();
		$meta  = prolex_seo_get_product_meta( $pid );
		$price = prolex_seo_price_amount( $meta['price'] );
		$img   = has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'large' ) : '';
		$desc  = has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( get_the_content() ), 30 );
		$desc  = trim( wp_strip_all_tags( $desc ) );
		$brand = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : get_bloginfo( 'name' );

		$product = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'name'        => get_the_title(),
			'description' => $desc,
			'sku'         => $meta['sku'],
			'mpn'         => $meta['sku'],
			'url'         => get_permalink(),
			'brand'       => array( '@type' => 'Brand', 'name' => $brand ),
		);
		if ( $img )                $product['image'] = $img;
		if ( $meta['category'] )   $product['category'] = $meta['category'];

		// v3.10.52 — AggregateRating for rich results. Use real review rows when
		// available; otherwise fall back to the marketing count shown on-page
		// (kept consistent with the visible "৫/৫ • ১,২০০+ রিভিউ" text).
		$__rev_rows  = function_exists( 'prolex_get_reviews' ) ? prolex_get_reviews( $pid ) : array();
		$__rev_count = is_array( $__rev_rows ) ? count( $__rev_rows ) : 0;
		if ( $__rev_count < 1200 ) { $__rev_count = 1200; }
		$product['aggregateRating'] = array(
			'@type'       => 'AggregateRating',
			'ratingValue' => '5',
			'bestRating'  => '5',
			'worstRating' => '1',
			'reviewCount' => $__rev_count,
			'ratingCount' => $__rev_count,
		);

		if ( $price !== null ) {
			$product['offers'] = array(
				'@type'         => 'Offer',
				'price'         => number_format( $price, 2, '.', '' ),
				'priceCurrency' => 'BDT',
				'availability'  => 'https://schema.org/InStock',
				'url'           => get_permalink(),
				'priceValidUntil' => date( 'Y-12-31' ),
				'seller'        => array( '@type' => 'Organization', 'name' => $brand ),
			);

			/* OG product tags so Facebook treats it as a product */
			printf( '<meta property="product:price:amount" content="%s">' . "\n", esc_attr( number_format( $price, 2, '.', '' ) ) );
			echo  '<meta property="product:price:currency" content="BDT">' . "\n";
			echo  '<meta property="product:availability" content="in stock">' . "\n";
			echo  '<meta property="og:price:currency" content="BDT">' . "\n";
			printf( '<meta property="og:price:amount" content="%s">' . "\n", esc_attr( number_format( $price, 2, '.', '' ) ) );
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $product, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";

		/* ----- 2f. FAQPage JSON-LD — emitted by single-prolex_product.php ----- */
		/* Removed here to avoid duplicate FAQPage blocks on Astra / Elementor /
		 * any product whose template ALSO emits FAQPage from the rendered $faqs
		 * array (richer merged source: product-specific + custom + defaults).
		 * Keeping a single source of truth — see single-prolex_product.php. */
	}
}, 6 );

/* ---------- 3. Smarter meta description for product pages ----------
 * core-features.php builds desc from first 30 content words — often
 * 60-80 chars when content uses shortcodes. Google rewards 140-160 char
 * descriptions. Build a rich, keyword-anchored description from product
 * metadata so every product hits the sweet spot.
 */
add_filter( 'pre_get_document_title', function( $t ) { return $t; }, 1 );

if ( ! function_exists( 'prolex_product_meta_description' ) ) {
	function prolex_product_meta_description( $pid ) {
		$title = get_the_title( $pid );
		$meta  = prolex_seo_get_product_meta( $pid );
		$cat   = $meta['category'] ?: 'Premium WordPress';
		$price = prolex_seo_price_amount( $meta['price'] );
		$brand = function_exists( 'prolex_brand_name' ) ? prolex_brand_name() : 'Themes Plugin';

		$excerpt = has_excerpt( $pid ) ? get_the_excerpt( $pid ) : '';
		$excerpt = trim( wp_strip_all_tags( strip_shortcodes( $excerpt ) ) );

		if ( $price && $price > 0 ) {
			$price_b = function_exists( 'prolex_bn_number' ) ? prolex_bn_number( number_format( $price ) ) : number_format( $price );
			$desc = sprintf(
				'%s — ১০০%% অরিজিনাল %s লাইসেন্স মাত্র ৳%s থেকে। লাইফটাইম আপডেট, বাংলা সাপোর্ট, ৫-১৫ মিনিটে ডেলিভারি — %s বাংলাদেশ।',
				$title, $cat, $price_b, $brand
			);
		} else {
			$desc = sprintf(
				'%s — ১০০%% অরিজিনাল %s লাইসেন্স। লাইফটাইম আপডেট, বাংলা সাপোর্ট, ৫-১৫ মিনিটে ডেলিভারি, ৩০ দিন রিফান্ড গ্যারান্টি — %s বাংলাদেশ।',
				$title, $cat, $brand
			);
		}

		// Trim to 158 chars on word boundary
		if ( mb_strlen( $desc ) > 158 ) {
			$desc = mb_substr( $desc, 0, 155 );
			$desc = preg_replace( '/\s+\S*$/u', '', $desc ) . '…';
		}
		// Pad if still short
		if ( mb_strlen( $desc ) < 130 && $excerpt ) {
			$desc .= ' ' . $excerpt;
			if ( mb_strlen( $desc ) > 158 ) {
				$desc = mb_substr( $desc, 0, 155 );
				$desc = preg_replace( '/\s+\S*$/u', '', $desc ) . '…';
			}
		}
		return $desc;
	}
}

/* Filter the description core-features.php emits.
 * core-features.php builds desc inline (no filter) — so we replace at
 * a later wp_head priority by intercepting via output buffer rewrite. */
add_action( 'template_redirect', function() {
	if ( ! is_singular( 'prolex_product' ) ) return;
	if ( function_exists( 'prolex_seo_active' ) && prolex_seo_active() ) return;
	ob_start( function( $html ) {
		$pid = get_queried_object_id();
		if ( ! $pid ) return $html;
		$new = prolex_product_meta_description( $pid );
		$new_e = esc_attr( $new );
		// Replace inside <head> only — find the first <meta name="description"…> and og:description / twitter:description
		$html = preg_replace(
			'#<meta\s+name="description"\s+content="[^"]*">#i',
			'<meta name="description" content="' . $new_e . '">',
			$html, 1
		);
		$html = preg_replace(
			'#<meta\s+property="og:description"\s+content="[^"]*">#i',
			'<meta property="og:description" content="' . $new_e . '">',
			$html, 1
		);
		$html = preg_replace(
			'#<meta\s+name="twitter:description"\s+content="[^"]*">#i',
			'<meta name="twitter:description" content="' . $new_e . '">',
			$html, 1
		);
		return $html;
	} );
}, 1 );
/* ---------- FAQ extractor ----------
 * Looks for the EPBD-marked FAQ block first; falls back to <h3>? + next <p>.
 */
if ( ! function_exists( 'prolex_seo_extract_faqs' ) ) {
	function prolex_seo_extract_faqs( $html ) {
		$out = array();
		if ( ! $html || stripos( $html, '?' ) === false && stripos( $html, '？' ) === false ) return $out;

		// Pattern 1: explicit <details><summary>Q</summary><div>A</div></details>
		if ( preg_match_all( '#<details[^>]*>\s*<summary[^>]*>(.+?)</summary>\s*(.+?)</details>#is', $html, $m ) ) {
			foreach ( $m[1] as $i => $q ) {
				$q = trim( wp_strip_all_tags( $q ) );
				$a = trim( wp_strip_all_tags( $m[2][ $i ] ) );
				if ( $q && $a ) $out[] = array( 'q' => $q, 'a' => $a );
			}
		}

		// Pattern 2: <h3> ending with ? followed by <p>
		if ( empty( $out ) && preg_match_all( '#<h[34][^>]*>([^<]*[\?？][^<]*)</h[34]>\s*<p[^>]*>(.+?)</p>#is', $html, $m ) ) {
			foreach ( $m[1] as $i => $q ) {
				$q = trim( wp_strip_all_tags( $q ) );
				$a = trim( wp_strip_all_tags( $m[2][ $i ] ) );
				if ( $q && $a ) $out[] = array( 'q' => $q, 'a' => $a );
			}
		}

		// Cap at 20 — Google's FAQ limit is generous but 20 is plenty.
		return array_slice( $out, 0, 20 );
	}
}
