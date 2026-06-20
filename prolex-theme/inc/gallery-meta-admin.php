<?php
/**
 * Gallery Image Meta Editor
 *
 * Adds a meta box to the prolex_product edit screen that lists every
 * gallery image (featured + attached) with editable alt-text and
 * caption fields, plus a preview of the auto-generated fallback that
 * will render if the field is left empty.
 *
 * @package Prolex
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Shared fallback generator used by both the front-end template and this
 * admin UI. Filters out filename-style attachment titles
 * (e.g. "wordfence-premium-1") and falls back to product title + position.
 */
if ( ! function_exists( 'prolex_gallery_fallback_label' ) ) {
    function prolex_gallery_fallback_label( $product_id, $attach_id, $index, $total, $type = 'alt' ) {
        $product_title = trim( (string) get_the_title( $product_id ) );
        $attach_title  = trim( (string) get_the_title( $attach_id ) );
        $is_filename_title = ( $attach_title !== '' )
            && ! preg_match( '/\s/u', $attach_title )
            && preg_match( '/^[A-Za-z0-9._-]+$/', $attach_title );
        $clean_attach = $is_filename_title ? '' : $attach_title;
        $position = sprintf(
            /* translators: 1: image index, 2: total images */
            __( 'ছবি %1$d / %2$d', 'prolex' ),
            $index + 1,
            max( 1, $total )
        );
        if ( $type === 'caption' ) {
            // No auto-caption — show only when a real attachment title exists; else stay empty.
            if ( $clean_attach ) { return $clean_attach; }
            return '';
        }
        if ( $clean_attach ) { return $clean_attach; }
        if ( $total > 1 )    { return $product_title . ' — ' . $position; }
        return $product_title;
    }
}

/**
 * Gather the ordered list of gallery attachment IDs for a product
 * (featured image first, then all post-attached images by menu_order).
 */
function prolex_get_product_gallery_ids( $product_id ) {
    $ids  = array();
    $feat = (int) get_post_thumbnail_id( $product_id );
    if ( $feat ) { $ids[] = $feat; }
    $children = get_children( array(
        'post_parent'    => $product_id,
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'orderby'        => 'menu_order ID',
        'order'          => 'ASC',
        'numberposts'    => 50,
    ) );
    if ( $children ) {
        foreach ( $children as $c ) {
            if ( ! in_array( (int) $c->ID, $ids, true ) ) {
                $ids[] = (int) $c->ID;
            }
        }
    }
    return $ids;
}

/* ---------- Register meta box ---------- */
add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'prolex_gallery_meta',
        '🖼️ ' . __( 'Gallery Image SEO (Alt & Caption)', 'prolex' ),
        'prolex_gallery_meta_box_render',
        'prolex_product',
        'normal',
        'high'
    );
} );

function prolex_gallery_meta_box_render( $post ) {
    $ids   = prolex_get_product_gallery_ids( $post->ID );
    $total = count( $ids );
    wp_nonce_field( 'prolex_gallery_meta_save', 'prolex_gallery_meta_nonce' );

    if ( ! $ids ) {
        echo '<p style="padding:14px;background:#fff8e1;border-left:4px solid #f0b400;margin:0;">';
        echo esc_html__( 'এই প্রোডাক্টে এখনো কোনো image নেই। Featured Image সেট করুন বা Media Library থেকে image attach করুন।', 'prolex' );
        echo '</p>';
        return;
    }
    ?>
    <p style="margin:0 0 14px;color:#50575e">
        <?php esc_html_e( 'প্রতিটি gallery image-এর alt text ও caption এখান থেকেই override করতে পারবেন। ফাঁকা রাখলে নিচে দেখানো auto-fallback টেক্সট ব্যবহার হবে (SEO + accessibility-এর জন্য)।', 'prolex' ); ?>
    </p>
    <div class="prolex-gallery-meta-list">
        <?php foreach ( $ids as $i => $aid ):
            $thumb = wp_get_attachment_image_url( $aid, 'thumbnail' );
            $alt   = (string) get_post_meta( $aid, '_wp_attachment_image_alt', true );
            $cap   = (string) wp_get_attachment_caption( $aid );
            $fb_alt = prolex_gallery_fallback_label( $post->ID, $aid, $i, $total, 'alt' );
            $fb_cap = prolex_gallery_fallback_label( $post->ID, $aid, $i, $total, 'caption' );
            $is_featured = ( $i === 0 && get_post_thumbnail_id( $post->ID ) == $aid );
            ?>
            <div class="prolex-gmeta-row">
                <div class="prolex-gmeta-thumb">
                    <?php if ( $thumb ): ?>
                        <img src="<?php echo esc_url( $thumb ); ?>" alt="" />
                    <?php endif; ?>
                    <div class="prolex-gmeta-pos">
                        <strong><?php echo esc_html( sprintf( __( 'ছবি %d / %d', 'prolex' ), $i + 1, $total ) ); ?></strong>
                        <?php if ( $is_featured ): ?>
                            <span class="prolex-gmeta-badge"><?php esc_html_e( 'Featured', 'prolex' ); ?></span>
                        <?php endif; ?>
                        <a href="<?php echo esc_url( get_edit_post_link( $aid ) ); ?>" target="_blank" class="prolex-gmeta-link">
                            <?php esc_html_e( 'Media Library-তে খুলুন ↗', 'prolex' ); ?>
                        </a>
                    </div>
                </div>
                <div class="prolex-gmeta-fields">
                    <p>
                        <label>
                            <strong><?php esc_html_e( 'Alt Text', 'prolex' ); ?></strong>
                            <span class="prolex-gmeta-hint">
                                <?php esc_html_e( 'খালি = auto:', 'prolex' ); ?>
                                <em><?php echo esc_html( $fb_alt ); ?></em>
                            </span>
                        </label>
                        <input type="text"
                               name="prolex_gmeta[<?php echo (int) $aid; ?>][alt]"
                               value="<?php echo esc_attr( $alt ); ?>"
                               placeholder="<?php echo esc_attr( $fb_alt ); ?>"
                               class="widefat" />
                    </p>
                    <p>
                        <label>
                            <strong><?php esc_html_e( 'Caption', 'prolex' ); ?></strong>
                            <span class="prolex-gmeta-hint">
                                <?php esc_html_e( 'খালি = auto:', 'prolex' ); ?>
                                <em><?php echo esc_html( $fb_cap ); ?></em>
                            </span>
                        </label>
                        <textarea name="prolex_gmeta[<?php echo (int) $aid; ?>][caption]"
                                  rows="2"
                                  class="widefat"
                                  placeholder="<?php echo esc_attr( $fb_cap ); ?>"><?php echo esc_textarea( $cap ); ?></textarea>
                    </p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <style>
        .prolex-gallery-meta-list{display:flex;flex-direction:column;gap:14px}
        .prolex-gmeta-row{display:grid;grid-template-columns:160px 1fr;gap:18px;padding:14px;border:1px solid #e1e3e6;border-radius:8px;background:#fafbfc}
        .prolex-gmeta-thumb img{width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:6px;border:1px solid #e1e3e6;background:#fff;display:block}
        .prolex-gmeta-pos{margin-top:8px;font-size:12px;line-height:1.6;color:#50575e}
        .prolex-gmeta-pos strong{display:block;color:#1d2327;font-size:13px}
        .prolex-gmeta-badge{display:inline-block;background:#2271b1;color:#fff;padding:1px 8px;border-radius:10px;font-size:11px;margin-top:4px}
        .prolex-gmeta-link{display:block;margin-top:6px;font-size:11px}
        .prolex-gmeta-fields p{margin:0 0 12px}
        .prolex-gmeta-fields p:last-child{margin-bottom:0}
        .prolex-gmeta-fields label{display:block;margin-bottom:4px;font-size:13px}
        .prolex-gmeta-hint{display:block;font-weight:400;font-size:11px;color:#50575e;margin-top:2px}
        .prolex-gmeta-hint em{color:#2271b1;font-style:normal}
        .prolex-gmeta-fields input,.prolex-gmeta-fields textarea{font-size:13px}
        @media (max-width:782px){.prolex-gmeta-row{grid-template-columns:1fr}}
    </style>
    <?php
}

/* ---------- Save handler ---------- */
add_action( 'save_post_prolex_product', function ( $post_id ) {
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
    if ( ! isset( $_POST['prolex_gallery_meta_nonce'] ) ) { return; }
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['prolex_gallery_meta_nonce'] ) ), 'prolex_gallery_meta_save' ) ) { return; }
    if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }
    if ( empty( $_POST['prolex_gmeta'] ) || ! is_array( $_POST['prolex_gmeta'] ) ) { return; }

    $valid_ids = prolex_get_product_gallery_ids( $post_id );
    foreach ( $_POST['prolex_gmeta'] as $aid => $fields ) {
        $aid = (int) $aid;
        if ( ! in_array( $aid, $valid_ids, true ) ) { continue; }
        if ( ! current_user_can( 'edit_post', $aid ) ) { continue; }

        $alt = isset( $fields['alt'] ) ? sanitize_text_field( wp_unslash( $fields['alt'] ) ) : '';
        $cap = isset( $fields['caption'] ) ? sanitize_textarea_field( wp_unslash( $fields['caption'] ) ) : '';

        // Alt: stored as attachment meta
        if ( $alt === '' ) {
            delete_post_meta( $aid, '_wp_attachment_image_alt' );
        } else {
            update_post_meta( $aid, '_wp_attachment_image_alt', $alt );
        }
        // Caption: stored as attachment post_excerpt
        $current = get_post_field( 'post_excerpt', $aid );
        if ( $cap !== $current ) {
            wp_update_post( array( 'ID' => $aid, 'post_excerpt' => $cap ) );
        }
    }
}, 10, 1 );
