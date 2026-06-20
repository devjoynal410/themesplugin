<?php
/**
 * Child override: Contact page.
 * Fully responsive, dark-theme tokens, dynamic values from Customizer.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$phone     = trim( (string) get_theme_mod( 'prolex_footer_phone', '+880 19190 52411' ) );
$wa_url    = trim( (string) get_theme_mod( 'prolex_footer_whatsapp', 'https://wa.me/8801919052411' ) );
$wa_label  = trim( (string) get_theme_mod( 'prolex_contact_wa_label', __( 'চ্যাট করুন এখনই', 'prolex' ) ) );
$address   = trim( (string) get_theme_mod( 'prolex_contact_address', __( 'নালিতাবাড়ী, শেরপুর, ময়মনসিংহ', 'prolex' ) ) );
$phone_tel = preg_replace( '/[^\d+]/', '', $phone );

get_header();
?>
<main class="epbd-contact-v2">

    <section class="ec2-hero">
        <div class="ec2-hero__bg" aria-hidden="true"></div>
        <div class="ec2-hero__inner">
            <p class="ec2-hero__eyebrow"><?php esc_html_e( 'Contact', 'prolex' ); ?></p>
            <h1 class="ec2-hero__title"><span class="ec2-grad"><?php esc_html_e( 'যোগাযোগ', 'prolex' ); ?></span> <?php esc_html_e( 'করুন', 'prolex' ); ?></h1>
            <p class="ec2-hero__sub"><?php esc_html_e( 'আমাদের টিম প্রতিদিন সকাল ৮টা – রাত ১০টা আপনার পাশে আছে।', 'prolex' ); ?></p>
        </div>
    </section>

    <section class="ec2-grid">
        <div class="ec2-info">
            <?php
            $items = array();
            if ( $phone ) {
                $items[] = array(
                    'icon'  => 'phone',
                    'title' => __( 'ফোন', 'prolex' ),
                    'value' => $phone,
                    'href'  => 'tel:' . $phone_tel,
                );
            }
            if ( $wa_url ) {
                $items[] = array(
                    'icon'  => 'chat',
                    'title' => __( 'WhatsApp', 'prolex' ),
                    'value' => $wa_label ?: __( 'চ্যাট করুন এখনই', 'prolex' ),
                    'href'  => $wa_url,
                    'ext'   => true,
                );
            }
            if ( $address ) {
                $items[] = array(
                    'icon'  => 'pin',
                    'title' => __( 'ঠিকানা', 'prolex' ),
                    'value' => $address,
                );
            }

            foreach ( $items as $i ) :
                $tag = ! empty( $i['href'] ) ? 'a' : 'div';
                $attrs = '';
                if ( ! empty( $i['href'] ) ) {
                    $attrs .= ' href="' . esc_url( $i['href'] ) . '"';
                    if ( ! empty( $i['ext'] ) ) {
                        $attrs .= ' target="_blank" rel="noopener noreferrer"';
                    }
                }
                ?>
                <<?php echo $tag; ?> class="ec2-info__card"<?php echo $attrs; // phpcs:ignore ?>>
                    <span class="ec2-info__icon" aria-hidden="true">
                        <?php
                        switch ( $i['icon'] ) {
                            case 'phone':
                                echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.37 1.9.72 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.35 1.85.59 2.81.72A2 2 0 0 1 22 16.92z"/></svg>';
                                break;
                            case 'chat':
                                echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>';
                                break;
                            case 'mail':
                                echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>';
                                break;
                            case 'pin':
                                echo '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>';
                                break;
                        }
                        ?>
                    </span>
                    <div class="ec2-info__body">
                        <p class="ec2-info__label"><?php echo esc_html( $i['title'] ); ?></p>
                        <p class="ec2-info__value"><?php echo esc_html( $i['value'] ); ?></p>
                    </div>
                </<?php echo $tag; ?>>
            <?php endforeach; ?>
        </div>

        <form class="ec2-form" method="post" action="<?php echo esc_url( $wa_url ?: '#' ); ?>" target="_blank" rel="noopener" onsubmit="return epbdContactToWa(event);">
            <h2 class="ec2-form__title"><?php esc_html_e( 'মেসেজ পাঠান', 'prolex' ); ?></h2>
            <div class="ec2-form__row">
                <label class="ec2-field">
                    <span class="ec2-field__label"><?php esc_html_e( 'নাম', 'prolex' ); ?></span>
                    <input type="text" name="ec2_name" maxlength="100" placeholder="<?php esc_attr_e( 'আপনার নাম', 'prolex' ); ?>" required />
                </label>
                <label class="ec2-field">
                    <span class="ec2-field__label"><?php esc_html_e( 'ইমেইল', 'prolex' ); ?></span>
                    <input type="email" name="ec2_email" maxlength="255" placeholder="you@example.com" required />
                </label>
            </div>
            <label class="ec2-field">
                <span class="ec2-field__label"><?php esc_html_e( 'বিষয়', 'prolex' ); ?></span>
                <input type="text" name="ec2_subject" maxlength="200" placeholder="<?php esc_attr_e( 'কী নিয়ে জানতে চান?', 'prolex' ); ?>" required />
            </label>
            <label class="ec2-field">
                <span class="ec2-field__label"><?php esc_html_e( 'মেসেজ', 'prolex' ); ?></span>
                <textarea name="ec2_message" rows="5" maxlength="2000" placeholder="<?php esc_attr_e( 'আপনার মেসেজ লিখুন...', 'prolex' ); ?>" required></textarea>
            </label>
            <button type="submit" class="ec2-form__btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                <?php esc_html_e( 'পাঠান', 'prolex' ); ?>
            </button>
            <p class="ec2-form__hint"><?php esc_html_e( 'সাবমিট করলে আপনার মেসেজ WhatsApp-এ ওপেন হবে — ১ ক্লিকে পাঠিয়ে দিন।', 'prolex' ); ?></p>
        </form>
    </section>
</main>

<?php
$prolex_contact_wa_json = wp_json_encode( $wa_url ?: 'https://wa.me/8801919052411' );
$prolex_contact_js = '(function(){var WA=' . $prolex_contact_wa_json . ';window.epbdContactToWa=function(e){e.preventDefault();var f=e.target;var name=(f.ec2_name.value||"").trim();var email=(f.ec2_email.value||"").trim();var subject=(f.ec2_subject.value||"").trim();var msg=(f.ec2_message.value||"").trim();if(!name||!email||!subject||!msg)return false;var text="নাম: "+name+"\n"+"ইমেইল: "+email+"\n"+"বিষয়: "+subject+"\n\n"+msg;var base=WA.split("?")[0];window.open(base+"?text="+encodeURIComponent(text),"_blank","noopener");return false;};})();';
if ( function_exists( 'wp_print_inline_script_tag' ) ) {
    wp_print_inline_script_tag( $prolex_contact_js, array( 'id' => 'epbd-contact-wa-js' ) );
} else {
    echo '<script id="epbd-contact-wa-js">' . $prolex_contact_js . '</script>';
}
?>

<?php get_footer();