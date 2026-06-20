<?php
/**
 * Themes Plugin Child — Website Login Access fields on checkout (v1.2.5)
 *
 * 1) JS-injects a fieldset into #pp-checkout-form for:
 *    - Website URL
 *    - Access Type: Temporary Login Link | Username+Password | পরে WhatsApp এ
 *    - Conditional inputs per type
 * 2) Captures the new POST keys into prolex_order meta on save.
 * 3) Adds an admin meta box on the order edit screen.
 * 4) Appends the access info to the admin notification email body.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/* 1) Inject fields into the checkout form via JS ------------------ */
add_action( 'wp_footer', 'prolex_child_checkout_access_inject', 99 );
function prolex_child_checkout_access_inject() {
    if ( ! is_page() ) { return; }
    $slug = get_post_field( 'post_name', get_queried_object_id() );
    $tpl  = get_page_template_slug( get_queried_object_id() );
    if ( 'checkout' !== $slug && ( ! $tpl || false === strpos( $tpl, 'checkout' ) ) ) { return; }
    ?>
    <style id="epbd-access-style">
      /* Dark "midnight glass" — matches checkout-midnight-glass.css */
      .pp-checkout .pp-access { display:flex; flex-direction:column; gap:12px; }
      .pp-checkout .pp-access legend { font-weight:700; }
      .pp-checkout .pp-access .pp-access__choice {
        display:grid; grid-template-columns:repeat(3,minmax(0,1fr));
        gap:10px; margin:.25rem 0 .25rem;
      }
      @media (max-width:640px){
        .pp-checkout .pp-access .pp-access__choice{grid-template-columns:1fr;}
      }
      .pp-checkout .pp-access .pp-access__choice label {
        display:flex; align-items:center; gap:.5rem; cursor:pointer;
        padding:12px 14px; border:1px solid rgba(30,41,59,1);
        border-radius:12px; background:rgba(2,6,23,.55);
        color:#e2e8f0; font-size:13.5px; font-weight:500;
        margin:0; transition:border-color .15s,background .15s;
      }
      .pp-checkout .pp-access .pp-access__choice label:hover{
        border-color:#475569; background:rgba(2,6,23,.8);
      }
      .pp-checkout .pp-access .pp-access__choice input[type="radio"]{
        accent-color:#a855f7; width:16px; height:16px; flex:0 0 auto; margin:0;
      }
      .pp-checkout .pp-access .pp-access__choice label:has(input:checked){
        background:rgba(168,85,247,.10);
        border-color:#a855f7;
        box-shadow:0 0 0 1px rgba(168,85,247,.35) inset;
      }
      .pp-checkout .pp-access .pp-access__panel{
        display:none; padding:14px 16px;
        background:rgba(2,6,23,.65);
        border:1px solid rgba(30,41,59,.8);
        border-radius:12px; margin-top:.25rem;
      }
      .pp-checkout .pp-access .pp-access__panel.is-active{ display:block; }
      .pp-checkout .pp-access .pp-access__panel label{ margin-bottom:10px; }
      .pp-checkout .pp-access .pp-access__panel label:last-of-type{ margin-bottom:0; }
      .pp-checkout .pp-access small.hint{
        display:block; color:#94a3b8; margin-top:.35rem;
        font-size:12.5px; line-height:1.6;
      }
      /* Make sure inputs inside pp-access pick up the same dark style as the rest of the form */
      .pp-checkout .pp-access input[type="text"],
      .pp-checkout .pp-access input[type="url"],
      .pp-checkout .pp-access input[type="password"]{
        width:100%; box-sizing:border-box;
      }
    </style>
    <script id="epbd-access-inject">
    (function () {
      var form = document.getElementById('pp-checkout-form');
      if (!form) { return; }
      if (form.querySelector('[name="website_url"]')) { return; }
      var html =
        '<fieldset class="pp-access">' +
          '<legend>🔐 সাইট অ্যাক্সেস তথ্য <span class="req">*</span> <small>(ইনস্টল/অ্যাক্টিভেশনের জন্য)</small></legend>' +
          '<label>আপনার ওয়েবসাইট URL <span class="req">*</span>' +
            '<input type="url" name="website_url" required placeholder="https://yoursite.com">' +
          '</label>' +
          '<div class="pp-access__choice" role="radiogroup" aria-label="Access Type">' +
            '<label><input type="radio" name="access_type" value="temp_url" checked> <span>🔗 Temporary Login Link (সুপারিশকৃত)</span></label>' +
            '<label><input type="radio" name="access_type" value="creds"> <span>👤 Username + Password</span></label>' +
            '<label><input type="radio" name="access_type" value="later"> <span>💬 পরে WhatsApp এ দেব</span></label>' +
          '</div>' +
          '<div class="pp-access__panel" data-panel="temp_url">' +
            '<label>Temporary Login URL' +
              '<input type="url" name="temp_login_url" placeholder="https://yoursite.com/wp-admin/?wtlwp_token=...">' +
            '</label>' +
            '<small class="hint">WP Admin → Users → "Temporary Login Without Password" প্লাগইন ইনস্টল করে ৬০ মিনিটের একটি লিংক তৈরি করে এখানে পেস্ট করুন। আপনার পাসওয়ার্ড আমাদের জানাতে হবে না।</small>' +
          '</div>' +
          '<div class="pp-access__panel" data-panel="creds">' +
            '<label>WP Admin Username' +
              '<input type="text" name="site_username" placeholder="admin" autocomplete="off">' +
            '</label>' +
            '<label>WP Admin Password' +
              '<input type="password" name="site_password" placeholder="••••••••" autocomplete="off">' +
            '</label>' +
            '<small class="hint">⚠️ কাজ শেষ হওয়ার পর অনুগ্রহ করে পাসওয়ার্ড পরিবর্তন করে নেবেন।</small>' +
          '</div>' +
          '<div class="pp-access__panel" data-panel="later">' +
            '<small class="hint">অর্ডার কনফার্ম হওয়ার পর আমরা WhatsApp এ যোগাযোগ করে লগইন তথ্য সংগ্রহ করব।</small>' +
          '</div>' +
        '</fieldset>';

      var wrap = document.createElement('div');
      wrap.innerHTML = html;
      var node = wrap.firstChild;
      var fieldsets = form.querySelectorAll('fieldset');
      var insertBefore = fieldsets.length >= 2 ? fieldsets[1] : form.querySelector('button[type="submit"]');
      if (insertBefore && insertBefore.parentNode === form) {
        form.insertBefore(node, insertBefore);
      } else {
        form.appendChild(node);
      }

      function syncPanels() {
        var checked = form.querySelector('[name="access_type"]:checked');
        var v = checked ? checked.value : 'temp_url';
        form.querySelectorAll('.pp-access__panel').forEach(function (p) {
          p.classList.toggle('is-active', p.dataset.panel === v);
        });
        var t  = form.querySelector('[name="temp_login_url"]');
        var u  = form.querySelector('[name="site_username"]');
        var pw = form.querySelector('[name="site_password"]');
        if (t)  { t.required  = (v === 'temp_url'); }
        if (u)  { u.required  = (v === 'creds'); }
        if (pw) { pw.required = (v === 'creds'); }
      }
      form.addEventListener('change', function (e) {
        if (e.target && e.target.name === 'access_type') { syncPanels(); }
      });
      syncPanels();
    }());
    </script>
    <?php
}

/* 2) Capture new fields when a prolex_order is saved -------------- */
add_action( 'save_post_prolex_order', 'prolex_child_capture_access_fields', 20, 3 );
function prolex_child_capture_access_fields( $post_id, $post, $update ) {
    if ( $update ) { return; }
    if ( ! isset( $_POST['prolex_action'] ) || 'place_order' !== $_POST['prolex_action'] ) { return; }
    // Parent already verified the nonce in the same request.
    $website  = esc_url_raw(        wp_unslash( $_POST['website_url']     ?? '' ) );
    $access   = sanitize_key(       wp_unslash( $_POST['access_type']     ?? 'later' ) );
    $username = sanitize_text_field( wp_unslash( $_POST['site_username']  ?? '' ) );
    $password = (string)             wp_unslash( $_POST['site_password']  ?? '' );
    $temp_url = esc_url_raw(        wp_unslash( $_POST['temp_login_url']  ?? '' ) );
    if ( $website )  { update_post_meta( $post_id, '_po_website_url',    $website ); }
    if ( $access )   { update_post_meta( $post_id, '_po_access_type',    $access ); }
    if ( $username ) { update_post_meta( $post_id, '_po_site_username',  $username ); }
    if ( $password ) { update_post_meta( $post_id, '_po_site_password',  $password ); }
    if ( $temp_url ) { update_post_meta( $post_id, '_po_temp_login_url', $temp_url ); }
}

/* 3) Admin meta box on order edit screen -------------------------- */
add_action( 'add_meta_boxes_prolex_order', function () {
    add_meta_box( 'epbd_access_box', '🔐 Website Login Access', 'prolex_child_render_access_box', 'prolex_order', 'normal', 'high' );
} );
function prolex_child_render_access_box( $post ) {
    $site   = get_post_meta( $post->ID, '_po_website_url',    true );
    $access = get_post_meta( $post->ID, '_po_access_type',    true );
    $u      = get_post_meta( $post->ID, '_po_site_username',  true );
    $p      = get_post_meta( $post->ID, '_po_site_password',  true );
    $temp   = get_post_meta( $post->ID, '_po_temp_login_url', true );
    $labels = array(
        'temp_url' => '🔗 Temporary Login Link',
        'creds'    => '👤 Username + Password',
        'later'    => '💬 পরে WhatsApp এ দেবে',
    );
    echo '<style>.epbd-access-row{display:grid;grid-template-columns:180px 1fr;gap:.5rem;padding:.6rem 0;border-bottom:1px solid #eee;} .epbd-access-row strong{color:#475569;} .epbd-access-row code{background:#f1f5f9;padding:.2rem .4rem;border-radius:.25rem;word-break:break-all;}</style>';
    echo '<div class="epbd-access">';
    echo '<div class="epbd-access-row"><strong>Website URL</strong><span>' . ( $site ? '<a href="' . esc_url( $site ) . '" target="_blank" rel="noopener">' . esc_html( $site ) . '</a>' : '<em>—</em>' ) . '</span></div>';
    echo '<div class="epbd-access-row"><strong>Access Type</strong><span>' . esc_html( $labels[ $access ] ?? '—' ) . '</span></div>';
    if ( 'temp_url' === $access ) {
        echo '<div class="epbd-access-row"><strong>Temp Login Link</strong><span>';
        if ( $temp ) {
            echo '<a class="button button-primary" href="' . esc_url( $temp ) . '" target="_blank" rel="noopener">🔓 এক ক্লিকে লগইন</a><br><code>' . esc_html( $temp ) . '</code>';
        } else {
            echo '<em>—</em>';
        }
        echo '</span></div>';
    } elseif ( 'creds' === $access ) {
        echo '<div class="epbd-access-row"><strong>Username</strong><span><code>' . esc_html( $u ?: '—' ) . '</code></span></div>';
        echo '<div class="epbd-access-row"><strong>Password</strong><span><code>' . esc_html( $p ?: '—' ) . '</code></span></div>';
    } else {
        echo '<div class="epbd-access-row"><strong>নোট</strong><span>কাস্টমার পরে WhatsApp এ লগইন তথ্য পাঠাবেন।</span></div>';
    }
    echo '</div>';
}

/* 4) Append access info to admin notification email -------------- */
add_filter( 'wp_mail', 'prolex_child_inject_access_in_mail' );
function prolex_child_inject_access_in_mail( $args ) {
    $subj = $args['subject'] ?? '';
    if ( false === stripos( $subj, 'নতুন অর্ডার' ) ) { return $args; }
    if ( ! preg_match( '/#(\d+)/u', $subj, $m ) ) { return $args; }
    $oid = (int) $m[1];
    if ( ! $oid ) { return $args; }
    $site   = get_post_meta( $oid, '_po_website_url',    true );
    $access = get_post_meta( $oid, '_po_access_type',    true );
    $u      = get_post_meta( $oid, '_po_site_username',  true );
    $p      = get_post_meta( $oid, '_po_site_password',  true );
    $temp   = get_post_meta( $oid, '_po_temp_login_url', true );
    if ( ! $site && ! $access ) { return $args; }
    $extra = "\n\n--- Website Login Access ---";
    if ( $site ) { $extra .= "\nWebsite: " . $site; }
    if ( 'temp_url' === $access ) {
        $extra .= "\nAccess: Temporary Login Link";
        if ( $temp ) { $extra .= "\nLink: " . $temp; }
    } elseif ( 'creds' === $access ) {
        $extra .= "\nAccess: Username + Password";
        if ( $u ) { $extra .= "\nUser: " . $u; }
        if ( $p ) { $extra .= "\nPass: " . $p; }
    } elseif ( 'later' === $access ) {
        $extra .= "\nAccess: পরে WhatsApp এ দেবে";
    }
    $args['message'] = ( $args['message'] ?? '' ) . $extra;
    return $args;
}
