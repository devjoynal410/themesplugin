<?php
/**
 * EPBD OpenAI / AI Assistant — v1.7.21
 *
 * - Reads connector 'openai' (or 'grok' / 'gemini' / 'claude') from API Connectors.
 * - Adds a meta box "EPBD AI Assistant" on post/page/product editor.
 * - REST endpoints (admin-only):
 *     POST /wp-json/epbd/v1/ai/generate     { topic, mode }
 *     POST /wp-json/epbd/v1/ai/seo          { post_id }
 *     POST /wp-json/epbd/v1/ai/alt          { attachment_id }
 *     POST /wp-json/epbd/v1/ai/product-desc { product_id }
 * - Bulk action on posts list: "AI rewrite for SEO".
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- Connector pickup ---------- */

function epbd_ai_pick_connector() {
    if ( ! function_exists( 'prolex_api_connectors_all' ) ) { return null; }
    $order = array( 'openai', 'grok', 'gemini', 'claude' );
    $all   = prolex_api_connectors_all();
    foreach ( $order as $id ) {
        if ( isset( $all[ $id ] ) && ! empty( $all[ $id ]['enabled'] ) && ! empty( $all[ $id ]['api_key'] ) ) {
            return $all[ $id ];
        }
    }
    foreach ( $all as $c ) {
        if ( ! empty( $c['enabled'] ) && ! empty( $c['api_key'] ) ) { return $c; }
    }
    return null;
}

/**
 * Call any OpenAI-compatible /chat/completions endpoint.
 * Returns text or WP_Error.
 */
function epbd_ai_chat( $system, $user, $opts = array() ) {
    $c = epbd_ai_pick_connector();
    if ( ! $c ) { return new WP_Error( 'no_ai', 'No AI connector configured. Add one at Settings → API Connectors.' ); }

    $base  = rtrim( (string) ( $c['base_url'] ?? 'https://api.openai.com/v1' ), '/' );
    $model = (string) ( $opts['model'] ?? ( $c['model'] ?? 'gpt-4o-mini' ) );

    $endpoint = $base . '/chat/completions';
    $body = array(
        'model'    => $model,
        'messages' => array(
            array( 'role' => 'system', 'content' => $system ),
            array( 'role' => 'user',   'content' => $user   ),
        ),
        'temperature' => $opts['temperature'] ?? 0.7,
    );
    if ( isset( $opts['max_tokens'] ) ) { $body['max_tokens'] = (int) $opts['max_tokens']; }

    $r = wp_remote_post( $endpoint, array(
        'timeout' => 60,
        'headers' => array(
            'Authorization' => 'Bearer ' . $c['api_key'],
            'Content-Type'  => 'application/json',
        ),
        'body'    => wp_json_encode( $body ),
    ) );
    if ( is_wp_error( $r ) ) { return $r; }
    $code = wp_remote_retrieve_response_code( $r );
    $resp = json_decode( wp_remote_retrieve_body( $r ), true );
    if ( $code !== 200 || empty( $resp['choices'][0]['message']['content'] ) ) {
        $err = $resp['error']['message'] ?? wp_remote_retrieve_body( $r );
        return new WP_Error( 'ai_http', 'AI API HTTP ' . $code . ': ' . $err );
    }
    return trim( (string) $resp['choices'][0]['message']['content'] );
}

/* ---------- REST endpoints ---------- */

add_action( 'rest_api_init', function () {
    $args = array(
        'permission_callback' => function () { return current_user_can( 'edit_posts' ); },
    );

    register_rest_route( 'epbd/v1', '/ai/generate', array_merge( $args, array(
        'methods'  => 'POST',
        'callback' => 'epbd_ai_rest_generate',
    ) ) );
    register_rest_route( 'epbd/v1', '/ai/seo', array_merge( $args, array(
        'methods'  => 'POST',
        'callback' => 'epbd_ai_rest_seo',
    ) ) );
    register_rest_route( 'epbd/v1', '/ai/alt', array_merge( $args, array(
        'methods'  => 'POST',
        'callback' => 'epbd_ai_rest_alt',
    ) ) );
    register_rest_route( 'epbd/v1', '/ai/product-desc', array_merge( $args, array(
        'methods'  => 'POST',
        'callback' => 'epbd_ai_rest_product_desc',
    ) ) );
} );

function epbd_ai_rest_generate( WP_REST_Request $req ) {
    $topic = sanitize_text_field( (string) $req->get_param( 'topic' ) );
    if ( $topic === '' ) { return new WP_Error( 'no_topic', 'topic required', array( 'status' => 400 ) ); }
    $sys = 'You are an SEO blog writer for a WordPress theme & plugin store (themesplugin.net). Write in clean HTML (<h2>, <p>, <ul>) — no <html>/<body>. Length 800-1500 words. Output strictly as JSON with keys: title, meta_description (max 155 chars), tags (comma-sep, 5-8), content_html.';
    $out = epbd_ai_chat( $sys, 'Write an SEO blog post about: ' . $topic, array( 'max_tokens' => 3000 ) );
    if ( is_wp_error( $out ) ) { return $out; }
    // Try to parse JSON; if model wrapped it, extract.
    $json = $out;
    if ( preg_match( '/\{.*\}/s', $out, $m ) ) { $json = $m[0]; }
    $parsed = json_decode( $json, true );
    if ( ! is_array( $parsed ) ) {
        return new WP_REST_Response( array( 'raw' => $out ), 200 );
    }
    return new WP_REST_Response( $parsed, 200 );
}

function epbd_ai_rest_seo( WP_REST_Request $req ) {
    $pid = (int) $req->get_param( 'post_id' );
    $p   = $pid ? get_post( $pid ) : null;
    if ( ! $p ) { return new WP_Error( 'no_post', 'post not found', array( 'status' => 404 ) ); }
    $sys = 'You are an SEO optimiser. Output JSON only: { "meta_title": (max 60 chars), "meta_description": (max 155 chars), "focus_keyword": (1-3 words) }.';
    $content = wp_strip_all_tags( $p->post_content );
    if ( mb_strlen( $content ) > 4000 ) { $content = mb_substr( $content, 0, 4000 ); }
    $usr = "Title: {$p->post_title}\n\nContent:\n{$content}";
    $out = epbd_ai_chat( $sys, $usr, array( 'max_tokens' => 400 ) );
    if ( is_wp_error( $out ) ) { return $out; }
    if ( preg_match( '/\{.*\}/s', $out, $m ) ) { $out = $m[0]; }
    $j = json_decode( $out, true );
    if ( ! is_array( $j ) ) { return new WP_REST_Response( array( 'raw' => $out ), 200 ); }
    // Save to Rank Math / Yoast meta if those keys exist.
    if ( ! empty( $j['meta_title'] ) )       { update_post_meta( $pid, 'rank_math_title',       $j['meta_title'] ); update_post_meta( $pid, '_yoast_wpseo_title',      $j['meta_title'] ); }
    if ( ! empty( $j['meta_description'] ) ) { update_post_meta( $pid, 'rank_math_description', $j['meta_description'] ); update_post_meta( $pid, '_yoast_wpseo_metadesc', $j['meta_description'] ); }
    if ( ! empty( $j['focus_keyword'] ) )    { update_post_meta( $pid, 'rank_math_focus_keyword', $j['focus_keyword'] ); update_post_meta( $pid, '_yoast_wpseo_focuskw', $j['focus_keyword'] ); }
    return new WP_REST_Response( $j, 200 );
}

function epbd_ai_rest_alt( WP_REST_Request $req ) {
    $aid = (int) $req->get_param( 'attachment_id' );
    $att = $aid ? get_post( $aid ) : null;
    if ( ! $att || $att->post_type !== 'attachment' ) { return new WP_Error( 'no_att', 'attachment not found', array( 'status' => 404 ) ); }
    $filename = wp_basename( get_attached_file( $aid ) );
    $sys = 'You write short SEO image alt text (5-12 words, descriptive, no quotes).';
    $out = epbd_ai_chat( $sys, "Image filename: $filename\nTitle: " . $att->post_title . "\nWrite alt text.", array( 'max_tokens' => 60 ) );
    if ( is_wp_error( $out ) ) { return $out; }
    $alt = trim( $out, " \"'.\n" );
    update_post_meta( $aid, '_wp_attachment_image_alt', $alt );
    return new WP_REST_Response( array( 'alt' => $alt ), 200 );
}

function epbd_ai_rest_product_desc( WP_REST_Request $req ) {
    $pid = (int) $req->get_param( 'product_id' );
    $p   = $pid ? get_post( $pid ) : null;
    if ( ! $p ) { return new WP_Error( 'no_prod', 'product not found', array( 'status' => 404 ) ); }
    $sys = 'You write WordPress theme/plugin product descriptions for an e-commerce store. Output clean HTML (<p>, <ul>, <h3>), 200-400 words, persuasive but factual. No code fences.';
    $usr = 'Product name: ' . $p->post_title;
    $out = epbd_ai_chat( $sys, $usr, array( 'max_tokens' => 900 ) );
    if ( is_wp_error( $out ) ) { return $out; }
    wp_update_post( array( 'ID' => $pid, 'post_content' => wp_kses_post( $out ) ) );
    return new WP_REST_Response( array( 'content' => $out ), 200 );
}

/* ---------- Editor meta box ---------- */

add_action( 'add_meta_boxes', function () {
    foreach ( array( 'post', 'page', 'product', 'prolex_product' ) as $pt ) {
        add_meta_box( 'epbd-ai-assistant', 'EPBD AI Assistant', 'epbd_ai_metabox_render', $pt, 'side', 'high' );
    }
} );

function epbd_ai_metabox_render( $post ) {
    $conf = epbd_ai_pick_connector();
    if ( ! $conf ) {
        echo '<p>Add an AI key at <a href="' . esc_url( admin_url( 'options-general.php?page=epbd-api-connectors' ) ) . '">API Connectors</a>.</p>';
        return;
    }
    ?>
    <p style="font-size:11px;color:#555;margin:0 0 8px">Using: <strong><?php echo esc_html( $conf['name'] ); ?></strong> (<?php echo esc_html( $conf['model'] ?? '' ); ?>)</p>
    <p><input type="text" id="epbd-ai-topic" placeholder="Blog topic…" style="width:100%"></p>
    <p>
        <button type="button" class="button button-primary" id="epbd-ai-generate">Generate Blog Post</button>
        <button type="button" class="button" id="epbd-ai-seo">Improve SEO meta</button>
        <button type="button" class="button" id="epbd-ai-product">Rewrite Product Desc</button>
    </p>
    <pre id="epbd-ai-out" style="max-height:240px;overflow:auto;background:#f6f7f7;padding:8px;font-size:11px;display:none"></pre>
    <script>
    (function () {
        const pid = <?php echo (int) $post->ID; ?>;
        const nonce = '<?php echo esc_js( wp_create_nonce( 'wp_rest' ) ); ?>';
        const out = document.getElementById('epbd-ai-out');
        const show = (txt) => { out.style.display = 'block'; out.textContent = typeof txt === 'string' ? txt : JSON.stringify(txt, null, 2); };
        const call = (path, body) => fetch('<?php echo esc_url_raw( rest_url( 'epbd/v1/' ) ); ?>' + path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': nonce },
            body: JSON.stringify(body)
        }).then(r => r.json());
        document.getElementById('epbd-ai-generate').onclick = () => {
            const t = document.getElementById('epbd-ai-topic').value.trim();
            if (!t) { alert('Enter a topic'); return; }
            show('Generating…');
            call('ai/generate', { topic: t }).then(show).catch(e => show(String(e)));
        };
        document.getElementById('epbd-ai-seo').onclick = () => {
            show('Analyzing…');
            call('ai/seo', { post_id: pid }).then((r) => { show(r); setTimeout(() => location.reload(), 1500); }).catch(e => show(String(e)));
        };
        document.getElementById('epbd-ai-product').onclick = () => {
            if (!confirm('Replace current product description with AI-generated copy?')) return;
            show('Writing…');
            call('ai/product-desc', { product_id: pid }).then((r) => { show('Saved. Reloading…'); setTimeout(() => location.reload(), 1000); }).catch(e => show(String(e)));
        };
    })();
    </script>
    <?php
}

/* ---------- Bulk action: AI rewrite for SEO ---------- */

add_filter( 'bulk_actions-edit-post', function ( $a ) { $a['epbd_ai_seo'] = 'EPBD: AI rewrite SEO meta'; return $a; } );
add_filter( 'handle_bulk_actions-edit-post', 'epbd_ai_handle_bulk_seo', 10, 3 );
function epbd_ai_handle_bulk_seo( $redirect, $action, $ids ) {
    if ( $action !== 'epbd_ai_seo' ) { return $redirect; }
    $ok = 0;
    foreach ( (array) $ids as $pid ) {
        $req = new WP_REST_Request( 'POST' );
        $req->set_param( 'post_id', (int) $pid );
        $res = epbd_ai_rest_seo( $req );
        if ( ! is_wp_error( $res ) ) { $ok++; }
    }
    return add_query_arg( 'epbd_ai_seo_done', $ok, $redirect );
}
add_action( 'admin_notices', function () {
    if ( ! isset( $_GET['epbd_ai_seo_done'] ) ) { return; }
    echo '<div class="notice notice-success is-dismissible"><p>EPBD AI: ' . (int) $_GET['epbd_ai_seo_done'] . ' posts updated.</p></div>';
} );