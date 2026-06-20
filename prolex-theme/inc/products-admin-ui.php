<?php
/**
 * Prolex Products — Admin UI enhancements
 * - Inline format validation for Features / Benefits / Steps / FAQs / Reviews / Tiers
 * - Rich repeater UI for Pricing Tiers (renders rows; serializes back to textarea)
 * - Live preview meta box (iframe of permalink, manual refresh + auto-refresh after WP Update)
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) return;
	$screen = get_current_screen();
	if ( ! $screen || $screen->post_type !== 'prolex_product' ) return;

	wp_enqueue_style(
		'prolex-admin-products',
		PROLEX_URI . '/assets/admin/products-editor.css',
		[],
		PROLEX_VERSION
	);
	wp_enqueue_script(
		'prolex-admin-products',
		PROLEX_URI . '/assets/admin/products-editor.js',
		[ 'jquery' ],
		PROLEX_VERSION,
		true
	);
} );

/* Live Preview meta box (side) */
add_action( 'add_meta_boxes', function () {
	add_meta_box(
		'prolex_live_preview',
		__( 'Live Preview', 'prolex' ),
		function ( $post ) {
			$url = get_preview_post_link( $post );
			?>
			<div class="prolex-live-preview">
				<div class="prolex-lp-toolbar">
					<button type="button" class="button" id="prolex-lp-refresh">🔄 Refresh</button>
					<a class="button" href="<?php echo esc_url( get_permalink( $post ) ); ?>" target="_blank" rel="noopener">↗ Open</a>
					<button type="button" class="button" id="prolex-lp-share"
						data-post="<?php echo (int) $post->ID; ?>"
						data-nonce="<?php echo esc_attr( wp_create_nonce( 'prolex_share_preview_' . $post->ID ) ); ?>">🔗 Share Preview</button>
					<label style="float:right;font-size:12px;color:#666"><input type="checkbox" id="prolex-lp-auto" checked> Auto after save</label>
				</div>
				<iframe id="prolex-lp-frame" src="<?php echo esc_url( add_query_arg( '_t', time(), $url ) ); ?>" style="width:100%;height:520px;border:1px solid #dcdcde;border-radius:4px;background:#fff"></iframe>
				<div id="prolex-lp-share-box" style="display:none;margin-top:8px;padding:10px;background:#f6f7f7;border:1px solid #dcdcde;border-radius:4px">
					<div style="display:flex;gap:6px;align-items:center">
						<input type="text" id="prolex-lp-share-url" readonly style="flex:1;font-family:monospace;font-size:12px" />
						<button type="button" class="button button-primary" id="prolex-lp-share-copy">Copy</button>
						<button type="button" class="button" id="prolex-lp-share-revoke" title="Disable this link">Revoke</button>
					</div>
					<p class="description" id="prolex-lp-share-meta" style="margin:6px 0 0"></p>
				</div>
				<p class="description">Save/Update করার পর প্রিভিউ স্বয়ংক্রিয়ভাবে রিফ্রেশ হবে।</p>
			</div>
			<?php
		},
		'prolex_product',
		'normal',
		'low'
	);
} );