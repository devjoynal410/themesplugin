<?php get_header(); ?>
<main class="prolex-home prolex-info-page">
    <section class="ph-hero ph-hero--compact">
        <div class="ph-hero__bg"></div>
        <div class="ph-container ph-container--narrow">
            <span class="ph-eyebrow"><span class="ph-dot"></span><?php echo esc_html( prolex_field( 'pg_hero_eyebrow', 'About' ) ); ?></span>
            <h1 class="ph-hero__title"><span class="ph-gradient"><?php echo esc_html( prolex_field( 'pg_hero_title', get_the_title() ) ); ?></span></h1>
            <p class="ph-hero__sub"><?php echo esc_html( prolex_field( 'pg_hero_subtitle', 'অরিজিনাল WordPress থিম, প্লাগইন, লাইসেন্স ও বাংলা সাপোর্ট — এক জায়গায়।' ) ); ?></p>
        </div>
    </section>
    <section class="ph-section">
        <div class="ph-container ph-container--narrow ps-prose">
            <?php while ( have_posts() ) : the_post(); ?>
                <?php if ( trim( wp_strip_all_tags( get_the_content() ) ) ) : the_content(); else : ?>
                    <h2>আমাদের লক্ষ্য</h2>
                    <p>বাংলাদেশের WordPress ইউজার, ফ্রিল্যান্সার ও এজেন্সিদের জন্য প্রিমিয়াম টুলস সহজ, সাশ্রয়ী এবং নিরাপদ করা।</p>
                    <h2>কেন আমাদের বেছে নেবেন?</h2>
                    <ul>
                        <li>১০০% অরিজিনাল লাইসেন্স সার্ভিস</li>
                        <li>ফ্রি ইনস্টলেশন সাপোর্ট</li>
                        <li>দ্রুত ডেলিভারি ও বাংলা সাপোর্ট</li>
                        <li>৩ দিন রিফান্ড গ্যারান্টি</li>
                    </ul>
                <?php endif; ?>
            <?php endwhile; ?>
        </div>
    </section>
</main>
<?php get_footer(); ?>