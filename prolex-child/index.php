<?php
/**
 * Child theme root index.php — delegate to parent theme template
 * to avoid shadowing parent's index.php fallback. Empty file
 * prevents directory listing of /wp-content/themes/prolex-child/.
 *
 * @package PixelPerfectChild
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$parent = trailingslashit( get_template_directory() ) . 'index.php';
if ( file_exists( $parent ) ) {
    require $parent;
}
