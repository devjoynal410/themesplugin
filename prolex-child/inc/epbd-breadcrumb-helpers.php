<?php
/**
 * Shared breadcrumb helpers — HTML renderer + BreadcrumbList JSON-LD.
 * Used by woocommerce.php (PDP + WC archives) and inc/epbd-archive-breadcrumb.php
 * (WP core archives), so loaded globally.
 *
 * @since prolex-child 1.6.150
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! function_exists( 'epbd_current_url' ) ) {
    function epbd_current_url() {
        $scheme = is_ssl() ? 'https' : 'http';
        $host   = isset( $_SERVER['HTTP_HOST'] ) ? wp_unslash( $_SERVER['HTTP_HOST'] ) : wp_parse_url( home_url(), PHP_URL_HOST );
        $uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
        return esc_url_raw( $scheme . '://' . $host . $uri );
    }
}

if ( ! function_exists( 'epbd_breadcrumb_jsonld' ) ) {
    /**
     * Emit BreadcrumbList JSON-LD for a list of crumbs.
     * @param array $items Each item: [ 'name' => string, 'item' => url ].
     * @param bool  $return If true, return string; else echo.
     */
    function epbd_breadcrumb_jsonld( array $items, $return = false ) {
        $items = array_values( array_filter( $items, function ( $it ) {
            return ! empty( $it['name'] );
        } ) );
        if ( count( $items ) < 2 ) { return $return ? '' : null; }
        $list = array();
        foreach ( $items as $i => $it ) {
            $entry = array(
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => wp_strip_all_tags( (string) $it['name'] ),
            );
            if ( ! empty( $it['item'] ) ) {
                $entry['item'] = esc_url_raw( $it['item'] );
            }
            $list[] = $entry;
        }
        $data = array(
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $list,
        );
        $html = "\n" . '<script type="application/ld+json" class="epbd-breadcrumb-jsonld">'
            . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
            . '</script>' . "\n";
        if ( $return ) { return $html; }
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
    }
}

if ( ! function_exists( 'epbd_render_archive_breadcrumb' ) ) {
    /**
     * Render visible "Home / Parent / Current" breadcrumb + matching JSON-LD.
     */
    function epbd_render_archive_breadcrumb( $current_label, $parent_label = 'Categories', $parent_url = '' ) {
        if ( ! $parent_url ) {
            $shop = function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'shop' ) : 0;
            $parent_url = ( $shop > 0 ) ? get_permalink( $shop ) : home_url( '/' );
        }
        ?>
        <nav class="epbd-pdp__breadcrumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'prolex' ); ?>">
            <div class="woocommerce-breadcrumb">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'prolex' ); ?></a>
                <span class="sep">/</span>
                <a href="<?php echo esc_url( $parent_url ); ?>"><?php echo esc_html( $parent_label ); ?></a>
                <span class="sep">/</span>
                <span><?php echo esc_html( $current_label ); ?></span>
            </div>
        </nav>
        <?php
        epbd_breadcrumb_jsonld( array(
            array( 'name' => __( 'Home', 'prolex' ), 'item' => home_url( '/' ) ),
            array( 'name' => $parent_label,          'item' => $parent_url ),
            array( 'name' => $current_label,         'item' => epbd_current_url() ),
        ) );
    }
}
