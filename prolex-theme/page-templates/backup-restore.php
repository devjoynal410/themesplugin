<?php
/**
 * Template Name: Service: Backup & Restore
 *
 * Pixel-perfect Backup Bliss Pro service page.
 * All content dynamic — see Settings → BRS Service + `prolex_brs_data` filter.
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$d  = prolex_brs_data();
$wa = function( $m ) { return prolex_brs_wa_link( $m ); };

$trust_chips = array_filter( array_map( 'trim', explode( '|', (string) ( $d['trust_chips'] ?? '' ) ) ) );
$hero_img    = get_template_directory_uri() . '/assets/images/brs-hero.jpg';
?>
<main class="brs-page">

    <!-- Urgency banner -->
    <div class="brs-urgency"><?php echo esc_html( $d['urgency'] ); ?></div>

    <!-- HERO -->
    <section class="brs-hero">
        <div class="brs-hero__mesh" aria-hidden="true"></div>
        <div class="brs-container brs-hero__grid">
            <div>
                <span class="brs-eyebrow"><span class="brs-dot"></span><?php echo esc_html( $d['hero_eyebrow'] ); ?></span>
                <h1 class="brs-hero__title">
                    <?php echo esc_html( $d['hero_title_1'] ); ?>
                    <span class="brs-grad-text"><?php echo esc_html( $d['hero_title_grad'] ); ?></span>
                    <?php echo esc_html( $d['hero_title_2'] ); ?>
                </h1>
                <p class="brs-hero__sub"><?php echo wp_kses_post( $d['hero_sub'] ); ?></p>
                <div class="brs-hero__cta">
                    <a href="<?php echo esc_url( $wa('আসসালামু আলাইকুম, আমার সাইটে WPvivid Pro সেটআপ দরকার। প্রাইস ও ডিটেইলস জানাবেন।') ); ?>" target="_blank" rel="noopener" class="brs-btn brs-btn--wa">💬 ফ্রি কনসাল্টেশন নিন</a>
                    <a href="#brs-packages" class="brs-btn brs-btn--premium">প্যাকেজ দেখুন →</a>
                </div>
                <?php if ( $trust_chips ) : ?>
                <div class="brs-hero__trust">
                    <?php foreach ( $trust_chips as $c ) : ?>
                        <span>✓ <?php echo esc_html( $c ); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="brs-hero__media">
                <div class="brs-hero__glow" aria-hidden="true"></div>
                <img src="<?php echo esc_url( $hero_img ); ?>" alt="WPvivid Pro WordPress ব্যাকআপ ও মাইগ্রেশন সার্ভিস বাংলাদেশ" width="1280" height="960" fetchpriority="high" decoding="async">
                <div class="brs-hero__chip">
                    <div class="brs-hero__avatars"><i></i><i></i><i></i></div>
                    <div>
                        <strong>৫০০+ Happy Clients</strong>
                        <em>★★★★★ 4.9/5</em>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- TRUST STATS -->
    <section class="brs-stats">
        <div class="brs-container brs-stats__grid">
            <?php foreach ( $d['stats'] as $s ) : ?>
                <div><div class="brs-stats__n brs-grad-text"><?php echo esc_html( $s[0] ); ?></div><div class="brs-stats__l"><?php echo esc_html( $s[1] ); ?></div></div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- FEATURES -->
    <section class="brs-section">
        <div class="brs-container">
            <div class="brs-head">
                <span class="brs-pill">কেন আমরা সেরা</span>
                <h2>৯+ Premium ফিচার এক প্যাকেজে</h2>
                <p>প্রতিটি ফিচার এন্টারপ্রাইজ-গ্রেড — সাশ্রয়ী দামে।</p>
            </div>
            <div class="brs-features">
                <?php foreach ( $d['features'] as $f ) : ?>
                    <article class="brs-feature">
                        <span class="brs-feature__line"></span>
                        <div class="brs-feature__icon"><?php echo esc_html( $f[0] ); ?></div>
                        <h3><?php echo esc_html( $f[1] ); ?></h3>
                        <p><?php echo esc_html( $f[2] ); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- PROCESS -->
    <section class="brs-section brs-tinted">
        <div class="brs-container">
            <div class="brs-head">
                <span class="brs-pill">সহজ ৫ ধাপ</span>
                <h2>কীভাবে কাজ করি — স্বচ্ছ প্রসেস</h2>
                <p>কোনো লুকানো চার্জ নেই, কোনো ঝামেলা নেই।</p>
            </div>
            <div class="brs-steps">
                <?php foreach ( $d['steps'] as $s ) : ?>
                    <article class="brs-step">
                        <div class="brs-step__n brs-grad-text"><?php echo esc_html( $s[0] ); ?></div>
                        <h3><?php echo esc_html( $s[1] ); ?></h3>
                        <p><?php echo esc_html( $s[2] ); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- PACKAGES -->
    <section id="brs-packages" class="brs-section">
        <div class="brs-container">
            <div class="brs-head">
                <span class="brs-pill">স্বচ্ছ প্রাইসিং</span>
                <h2>আপনার প্রয়োজন মতো প্যাকেজ বেছে নিন</h2>
                <p>🔥 <strong class="brs-brand-text">৫০% অগ্রিম + ৫০% কাজ শেষে</strong> — bKash / Nagad / Rocket গ্রহণযোগ্য</p>
            </div>
            <div class="brs-packages">
                <?php foreach ( $d['packages'] as $p ) : $feat = ! empty( $p['featured'] ); ?>
                    <article class="brs-pkg<?php echo $feat ? ' is-featured' : ''; ?>">
                        <?php if ( $feat ) : ?><div class="brs-pkg__ribbon">⭐ MOST POPULAR</div><?php endif; ?>
                        <div class="brs-pkg__tag"><?php echo esc_html( $p['tag'] ); ?></div>
                        <h3 class="brs-pkg__name"><?php echo esc_html( $p['name'] ); ?></h3>
                        <p class="brs-pkg__desc"><?php echo esc_html( $p['desc'] ); ?></p>
                        <div class="brs-pkg__price">
                            <span class="<?php echo $feat ? 'brs-grad-text' : 'brs-brand-text'; ?>">৳<?php echo esc_html( $p['price'] ); ?></span>
                            <small>/ এককালীন</small>
                        </div>
                        <div class="brs-pkg__terms">✓ ৫০% অগ্রিম, ৫০% কাজ শেষে</div>
                        <hr>
                        <ul>
                            <?php foreach ( $p['items'] as $it ) : ?>
                                <li><span>✓</span><?php echo esc_html( $it ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="<?php echo esc_url( $wa( $p['wa'] ) ); ?>" target="_blank" rel="noopener" class="brs-btn brs-pkg__cta<?php echo $feat ? ' is-featured' : ''; ?>">
                            <?php echo esc_html( $p['cta'] ); ?> →
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- PAYMENT TERMS -->
    <section class="brs-section brs-section--snug">
        <div class="brs-container">
            <div class="brs-terms">
                <div class="brs-terms__grid">
                    <div><div class="brs-terms__icon">💰</div><h3>পেমেন্ট পদ্ধতি</h3><p><strong>৫০% অগ্রিম</strong> — কাজ শুরুর সময়<br><strong>৫০% বাকি</strong> — কাজ ডেলিভারির পর</p><em>✓ চাইলে Full Advance এও পেমেন্ট করা যাবে</em></div>
                    <div><div class="brs-terms__icon">📱</div><h3>গ্রহণযোগ্য মাধ্যম</h3><p>✓ bKash (Send Money / Payment)<br>✓ Nagad / Rocket<br>✓ ব্যাংক ট্রান্সফার (DBBL/BRAC)</p></div>
                    <div><div class="brs-terms__icon">🛡️</div><h3>আমাদের গ্যারান্টি</h3><p>কাজ পছন্দ না হলে <strong>১০০% টাকা ফেরত</strong>। কোনো প্রশ্ন নয়।</p></div>
                </div>
            </div>
        </div>
    </section>

    <!-- ADD-ONS -->
    <section id="brs-addons" class="brs-section brs-tinted">
        <div class="brs-container">
            <div class="brs-head">
                <span class="brs-pill">অতিরিক্ত সার্ভিস</span>
                <h2>Add-on সার্ভিস — দাম ও ডেলিভারি টাইম</h2>
                <p>প্রয়োজনে যেকোনো সার্ভিস অ্যাড করুন — স্বচ্ছ প্রাইস ও সময়।</p>
            </div>
            <div class="brs-addons">
                <?php foreach ( $d['addons'] as $a ) : ?>
                    <article class="brs-addon">
                        <div class="brs-addon__head">
                            <div class="brs-addon__icon"><?php echo esc_html( $a[0] ); ?></div>
                            <div class="brs-addon__body">
                                <div class="brs-addon__top">
                                    <h3><?php echo esc_html( $a[1] ); ?></h3>
                                    <span class="brs-brand-text"><?php echo esc_html( $a[2] ); ?></span>
                                </div>
                                <p><?php echo esc_html( $a[4] ); ?></p>
                            </div>
                        </div>
                        <div class="brs-addon__foot">
                            <span>⏱️ ডেলিভারি: <strong><?php echo esc_html( $a[3] ); ?></strong></span>
                            <a href="<?php echo esc_url( $wa( 'Add-on: ' . $a[1] . ' (' . $a[2] . ') নিতে চাই।' ) ); ?>" target="_blank" rel="noopener" class="brs-btn brs-btn--wa brs-btn--sm">অর্ডার →</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- COMPARE TABLE -->
    <section class="brs-section">
        <div class="brs-container brs-narrow">
            <div class="brs-head">
                <h2>আমরা vs অন্যান্য সার্ভিস</h2>
                <p>কেন বাংলাদেশের ক্লায়েন্টরা আমাদের বেছে নেয়।</p>
            </div>
            <div class="brs-compare">
                <table>
                    <thead><tr><th>ফিচার</th><th>WP Backup BD ⭐</th><th>বিদেশি ফ্রিল্যান্সার</th></tr></thead>
                    <tbody>
                        <?php foreach ( $d['compare'] as $r ) : ?>
                            <tr><td><?php echo esc_html( $r[0] ); ?></td><td class="brs-yes"><?php echo esc_html( $r[1] ); ?></td><td class="brs-no"><?php echo esc_html( $r[2] ); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- TESTIMONIALS -->
    <section class="brs-section brs-tinted">
        <div class="brs-container">
            <div class="brs-head">
                <span class="brs-pill">রিভিউ</span>
                <h2>৫০০+ ক্লায়েন্ট যা বলছেন</h2>
                <p>যাচাই করা প্রকৃত রিভিউ।</p>
            </div>
            <div class="brs-tests">
                <?php foreach ( $d['testimonials'] as $t ) : ?>
                    <article class="brs-test">
                        <div class="brs-test__stars"><?php echo str_repeat( '★', (int) $t[3] ); ?></div>
                        <p>"<?php echo esc_html( $t[2] ); ?>"</p>
                        <div class="brs-test__who"><strong><?php echo esc_html( $t[0] ); ?></strong><em><?php echo esc_html( $t[1] ); ?></em></div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- GUARANTEE -->
    <section class="brs-section brs-section--snug">
        <div class="brs-container">
            <div class="brs-guarantee">
                <?php foreach ( $d['guarantee'] as $g ) : ?>
                    <div><div class="brs-guarantee__icon"><?php echo esc_html( $g[0] ); ?></div><h3><?php echo esc_html( $g[1] ); ?></h3><p><?php echo esc_html( $g[2] ); ?></p></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section class="brs-section">
        <div class="brs-container brs-faq-wrap">
            <div class="brs-head">
                <span class="brs-pill">FAQ</span>
                <h2>প্রায়শই জিজ্ঞাসিত প্রশ্ন</h2>
                <p>অর্ডারের আগে যা জানা দরকার।</p>
            </div>
            <div class="brs-faqs">
                <?php foreach ( $d['faqs'] as $q ) : ?>
                    <details class="brs-faq">
                        <summary><?php echo esc_html( $q[0] ); ?><span>+</span></summary>
                        <p><?php echo esc_html( $q[1] ); ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
            <div class="brs-faq-cta">
                <a href="<?php echo esc_url( $wa('আমার আরও কিছু প্রশ্ন আছে WPvivid সার্ভিস নিয়ে।') ); ?>" target="_blank" rel="noopener" class="brs-btn brs-btn--wa">💬 আরও প্রশ্ন? WhatsApp এ জিজ্ঞেস করুন</a>
            </div>
        </div>
    </section>

    <!-- FINAL CTA -->
    <section class="brs-section">
        <div class="brs-container">
            <div class="brs-final">
                <div class="brs-final__mesh" aria-hidden="true"></div>
                <div class="brs-final__inner">
                    <span class="brs-final__chip">⚡ আজই শুরু করুন</span>
                    <h2>মাত্র ১,৫০০৳ এ WordPress সাইট সুরক্ষিত করুন</h2>
                    <p>একবার সাইট হারালে ফেরানো কঠিন। আজই আমাদের সাথে যোগাযোগ করুন — ৫০% অগ্রিম, বাকি কাজ শেষে।</p>
                    <div class="brs-final__cta">
                        <a href="<?php echo esc_url( $wa('আসসালামু আলাইকুম, আজই WPvivid সার্ভিস নিতে চাই।') ); ?>" target="_blank" rel="noopener" class="brs-btn brs-btn--white">💬 WhatsApp এ অর্ডার করুন</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Floating WhatsApp -->
    <a href="<?php echo esc_url( $wa('আসসালামু আলাইকুম, WPvivid Pro সার্ভিস সম্পর্কে জানতে চাই।') ); ?>" target="_blank" rel="noopener" class="brs-float-wa" aria-label="WhatsApp">
        <span>💬</span><span class="brs-float-wa__txt">WhatsApp চ্যাট</span>
    </a>
</main>
<?php get_footer();
