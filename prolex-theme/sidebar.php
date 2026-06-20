<?php
/**
 * Sidebar template
 * @package Prolex
 */
if ( ! is_active_sidebar( 'sidebar-1' ) ) { return; }
?>
<aside id="secondary" class="widget-area" role="complementary">
    <?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
