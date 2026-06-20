<?php get_header(); ?>
<main class="prolex-home prolex-info-page">
    <section class="ph-hero ph-hero--compact">
        <div class="ph-hero__bg"></div>
        <div class="ph-container ph-container--narrow">
            <span class="ph-eyebrow"><span class="ph-dot"></span><?php echo esc_html( prolex_field( 'pg_hero_eyebrow', 'Refund' ) ); ?></span>
            <h1 class="ph-hero__title"><span class="ph-gradient"><?php echo esc_html( prolex_field( 'pg_hero_title', get_the_title() ) ); ?></span></h1>
            <p class="ph-hero__sub"><?php echo esc_html( prolex_field( 'pg_hero_subtitle', 'প্রোডাক্ট কাজ না করলে দ্রুত সাপোর্ট ও যোগ্য অর্ডারে রিফান্ড গ্যারান্টি।' ) ); ?></p>
        </div>
    </section>
    <section class="ph-section">
        <div class="ph-container ph-container--narrow ps-prose">
            <?php while ( have_posts() ) : the_post(); ?>
                <?php if ( trim( wp_strip_all_tags( get_the_content() ) ) ) : the_content(); else : ?>
                    <h2>৩০ দিন প্রি-অ্যাক্টিভেশন রিফান্ড গ্যারান্টি</h2>
                    <p>লাইসেন্স অ্যাক্টিভেট করার আগে অর্ডারের ৩০ দিনের মধ্যে ক্যানসেল করলে ১০০% রিফান্ড পাবেন। অ্যাক্টিভেট হয়ে গেলে রিফান্ড applicable নয় — কারণ একবার ব্যবহার শুরু হলে license key revoke করা যায় না।</p>
                    <ul>
                        <li>অ্যাক্টিভেশনের আগে ৩০ দিনের মধ্যে cancel করলে full refund।</li>
                        <li>সমস্যা হলে প্রথমে আমাদের ফ্রি বাংলা সাপোর্ট টিমে জানান — অধিকাংশ ইস্যু সমাধান হয়ে যায়।</li>
                        <li>ভুল তথ্য বা থার্ড-পার্টি কনফ্লিক্টে refund applicable নয়; সাপোর্ট দেওয়া হবে।</li>
                    </ul>
                <?php endif; ?>
            <?php endwhile; ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>