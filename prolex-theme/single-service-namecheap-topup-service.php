<?php
/**
 * Single Service: Namecheap Top-Up
 * Premium custom landing template — WP hierarchy: single-{post_type}-{slug}.php
 *
 * @package Prolex
 */
$wa_raw = get_theme_mod( 'prolex_whatsapp_number', '8801919052411' );
$wa     = preg_replace( '/[^0-9]/', '', $wa_raw );
if ( ! $wa ) { $wa = '8801919052411'; }
$bkash  = get_theme_mod( 'prolex_bkash_number', '01919-052411' );
$email  = get_theme_mod( 'prolex_contact_email', 'admin@themesplugin.net' );
$rate   = (float) get_theme_mod( 'prolex_namecheap_rate', 147 );
get_header(); ?>

<main id="primary" class="ncu-main">

<!-- ============ HERO ============ -->
<section class="ncu-hero">
    <div class="ncu-hero__bg" aria-hidden="true">
        <div class="ncu-orb ncu-orb--a"></div>
        <div class="ncu-orb ncu-orb--b"></div>
        <div class="ncu-grid"></div>
    </div>
    <div class="ncu-container">
        <div class="ncu-hero__inner">
            <span class="ncu-pill"><span class="ncu-pill__dot"></span> Bangladesh Top-Up Service · Live Now</span>
            <h1 class="ncu-hero__title">Namecheap <em>Top-Up</em><br><span class="ncu-hero__sub-title">বাংলাদেশ থেকে</span></h1>
            <p class="ncu-hero__desc">bKash / Nagad দিয়ে মাত্র ৫–৩০ মিনিটে আপনার Namecheap অ্যাকাউন্টে ডলার ব্যালেন্স যোগ করুন।</p>

            <div class="ncu-hero__cards">
                <div class="ncu-hcard">
                    <span class="ncu-hcard__label">CURRENT RATE</span>
                    <strong class="ncu-hcard__val ncu-c-amber"><?php echo esc_html( number_format( $rate, 0 ) ); ?> <small>৳</small></strong>
                    <span class="ncu-hcard__hint">per 1 USD</span>
                </div>
                <div class="ncu-hcard">
                    <span class="ncu-hcard__label">DELIVERY</span>
                    <strong class="ncu-hcard__val ncu-c-emerald">5–30</strong>
                    <span class="ncu-hcard__hint">Minutes</span>
                </div>
                <div class="ncu-hcard">
                    <span class="ncu-hcard__label">PAYMENT</span>
                    <strong class="ncu-hcard__val ncu-c-pink">bKash</strong>
                    <span class="ncu-hcard__hint">Nagad &amp; more</span>
                </div>
            </div>

            <div class="ncu-hero__stats">
                <div><strong>5475+</strong><span>মোট অর্ডার</span></div>
                <div><strong>3</strong><span>আজকের অর্ডার</span></div>
                <div><strong>5.0★</strong><span>রেটিং</span></div>
                <div><strong>৳45</strong><span>আজ খরচ</span></div>
            </div>

            <div class="ncu-hero__cta">
                <a href="#order" class="ncu-btn ncu-btn--primary">📋 এখনই অর্ডার করুন</a>
                <a href="https://wa.me/<?php echo esc_attr( $wa ); ?>?text=<?php echo rawurlencode( 'আমি Namecheap Top-Up করতে চাই।' ); ?>" target="_blank" rel="noopener" class="ncu-btn ncu-btn--ghost">💬 WhatsApp করুন</a>
            </div>
        </div>
    </div>
</section>

<!-- ============ INTRO ============ -->
<section class="ncu-section">
    <div class="ncu-container ncu-narrow">
        <h2 class="ncu-h2">বাংলাদেশ থেকে Namecheap Top-Up সার্ভিস</h2>
        <p class="ncu-lead">বাংলাদেশের ফ্রিল্যান্সার, ডেভেলপার ও ব্যবসায়ীদের জন্য <strong>আন্তর্জাতিক কার্ড ছাড়া</strong> Namecheap-এ ডলার যোগ করার সবচেয়ে সহজ সমাধান।</p>
        <p class="ncu-lead"><strong>Themes Plugin</strong> — WordPress ও ওয়েব সার্ভিসে ৮+ বছরের অভিজ্ঞতাসম্পন্ন বিশ্বস্ত সার্ভিস প্রদানকারী। ১০০০+ সফল অর্ডার, ১০৫+ দেশের ক্লায়েন্ট, Fiverr-এ ৫.০★ রেটিং।</p>
    </div>
</section>

<!-- ============ LIVE ACTIVITY ============ -->
<section class="ncu-section ncu-section--alt">
    <div class="ncu-container">
        <div class="ncu-block-head">
            <span class="ncu-eyebrow">// Live Activity Counter</span>
            <h2 class="ncu-h2">আজকের লাইভ পরিসংখ্যান</h2>
            <p class="ncu-muted">আজ midnight থেকে গণনা শুরু</p>
        </div>
        <div class="ncu-live-grid">
            <div class="ncu-live"><span>আজকের অর্ডার</span><strong>3</strong></div>
            <div class="ncu-live"><span>আজ মোট খরচ</span><strong>৳45</strong></div>
            <div class="ncu-live"><span>মোট অর্ডার</span><strong>5475</strong></div>
            <div class="ncu-live"><span>এখন সক্রিয়</span><strong>24/7</strong></div>
        </div>

        <div class="ncu-spend">
            <h3>📊 Daily Spend Overview</h3>
            <div class="ncu-spend__row">
                <div><span>আজকের অর্ডার</span><strong>3</strong></div>
                <div><span>আজ মোট টপ-আপ</span><strong>৳45</strong></div>
                <div><span>গড় অর্ডার সাইজ</span><strong>৳15</strong></div>
            </div>
            <h4>সর্বশেষ অর্ডার activity</h4>
            <ul class="ncu-activity">
                <li><span class="ncu-av">ত</span><div><strong>তানভীর</strong><small>চট্টগ্রাম</small></div><b>৳15</b></li>
                <li><span class="ncu-av">স</span><div><strong>সাব্বির</strong><small>সিলেট</small></div><b>৳10</b></li>
                <li><span class="ncu-av">র</span><div><strong>রাকিবুল</strong><small>ঢাকা</small></div><b>৳20</b></li>
            </ul>
        </div>
    </div>
</section>

<!-- ============ CALCULATOR ============ -->
<section class="ncu-section" id="calculator">
    <div class="ncu-container ncu-narrow">
        <div class="ncu-calc">
            <header>
                <h2 class="ncu-h2">💱 ডলার রেট ক্যালকুলেটর</h2>
                <p class="ncu-muted">Namecheap Top-Up — USD ↔ BDT কনভার্শন + কমিশন/চার্জ সহ পূর্ণ ব্রেকডাউন</p>
            </header>

            <div class="ncu-calc__grid">
                <label>আপনি কিনবেন (USD)
                    <div class="ncu-input"><span>$</span><input type="number" id="ncu-usd" min="1" step="1" value="10"></div>
                </label>
                <div class="ncu-calc__arrow">⇌</div>
                <label>সমপরিমাণ (BDT)
                    <div class="ncu-input"><span>৳</span><input type="number" id="ncu-bdt" readonly></div>
                </label>
            </div>

            <div class="ncu-presets">
                <span>কুইক প্রিসেট</span>
                <button type="button" data-usd="10">৳10</button>
                <button type="button" data-usd="20">৳20</button>
                <button type="button" data-usd="50">৳50</button>
                <button type="button" data-usd="100">৳100</button>
                <button type="button" data-usd="200">৳200</button>
            </div>

            <label class="ncu-comm">কমিশন / সার্ভিস চার্জ (%)
                <input type="number" id="ncu-comm" min="0" max="50" step="0.1" value="0">
            </label>
            <div class="ncu-presets ncu-presets--sm">
                <span>প্রিসেট %</span>
                <button type="button" data-comm="0">0%</button>
                <button type="button" data-comm="2">2%</button>
                <button type="button" data-comm="3">3%</button>
                <button type="button" data-comm="5">5%</button>
                <button type="button" data-comm="10">10%</button>
            </div>

            <div class="ncu-break">
                <div><span>বেস অ্যামাউন্ট</span><small>USD × Rate</small><strong id="ncu-base">০ ৳</strong></div>
                <div><span>কমিশন</span><small id="ncu-comm-lbl">0% × বেস</small><strong id="ncu-comm-amt">০ ৳</strong></div>
                <div class="ncu-break--total"><span>মোট পেমেন্ট</span><small id="ncu-total-lbl">৳0 @ <?php echo esc_html( number_format( $rate, 0 ) ); ?> ৳/USD</small><strong id="ncu-total">০ ৳</strong></div>
            </div>

            <a id="ncu-wa-link" target="_blank" rel="noopener" class="ncu-btn ncu-btn--primary ncu-btn--block" href="https://wa.me/<?php echo esc_attr( $wa ); ?>">📲 WhatsApp এ অর্ডার করুন</a>
            <p class="ncu-muted ncu-center">পেমেন্ট bKash/Nagad এ — ভেরিফিকেশনের পর ৫–৩০ মিনিটে ডেলিভারি</p>
        </div>
    </div>
</section>

<!-- ============ WHY US ============ -->
<section class="ncu-section ncu-section--alt">
    <div class="ncu-container">
        <div class="ncu-block-head">
            <span class="ncu-eyebrow">// আমাদের সার্ভিসের বিশেষত্ব</span>
            <h2 class="ncu-h2">কেন আমাদের সার্ভিস বেছে নেবেন?</h2>
        </div>
        <div class="ncu-feature-grid">
            <div class="ncu-feature"><div class="ncu-feature__ic">⚡</div><h3>দ্রুততম ডেলিভারি</h3><p>মাত্র ৫–৩০ মিনিটে অ্যাকাউন্টে ব্যালেন্স যোগ।</p></div>
            <div class="ncu-feature"><div class="ncu-feature__ic">🔒</div><h3>১০০% নিরাপদ</h3><p>পাসওয়ার্ড চাওয়া হয় না, অফিসিয়াল পদ্ধতি।</p></div>
            <div class="ncu-feature"><div class="ncu-feature__ic">💳</div><h3>লোকাল পেমেন্ট</h3><p>bKash, Nagad সাপোর্ট। কার্ডের প্রয়োজন নেই।</p></div>
            <div class="ncu-feature"><div class="ncu-feature__ic">📸</div><h3>স্ক্রিনশট প্রমাণ</h3><p>সফল টপ-আপের পর WhatsApp-এ প্রমাণ।</p></div>
        </div>
    </div>
</section>

<!-- ============ PRICING ============ -->
<section class="ncu-section">
    <div class="ncu-container">
        <div class="ncu-block-head">
            <span class="ncu-eyebrow">// মূল্য তালিকা</span>
            <h2 class="ncu-h2">স্বচ্ছ ও সহজ প্রাইসিং</h2>
        </div>
        <div class="ncu-pricing">
            <div class="ncu-price">
                <span class="ncu-price__tier">Basic</span>
                <div class="ncu-price__usd">৳10</div>
                <div class="ncu-price__bdt"><strong><?php echo esc_html( number_format( 10 * $rate ) ); ?></strong> ৳</div>
                <a href="https://wa.me/<?php echo esc_attr( $wa ); ?>?text=<?php echo rawurlencode( 'Namecheap Top-Up — $10' ); ?>" target="_blank" rel="noopener" class="ncu-btn ncu-btn--ghost ncu-btn--block">অর্ডার করুন</a>
            </div>
            <div class="ncu-price ncu-price--featured">
                <span class="ncu-price__badge">সবচেয়ে জনপ্রিয়</span>
                <span class="ncu-price__tier">Standard</span>
                <div class="ncu-price__usd">৳20</div>
                <div class="ncu-price__bdt"><strong><?php echo esc_html( number_format( 20 * $rate ) ); ?></strong> ৳</div>
                <a href="https://wa.me/<?php echo esc_attr( $wa ); ?>?text=<?php echo rawurlencode( 'Namecheap Top-Up — $20' ); ?>" target="_blank" rel="noopener" class="ncu-btn ncu-btn--primary ncu-btn--block">অর্ডার করুন</a>
            </div>
            <div class="ncu-price">
                <span class="ncu-price__tier">Pro</span>
                <div class="ncu-price__usd">৳50</div>
                <div class="ncu-price__bdt"><strong><?php echo esc_html( number_format( 50 * $rate ) ); ?></strong> ৳</div>
                <a href="https://wa.me/<?php echo esc_attr( $wa ); ?>?text=<?php echo rawurlencode( 'Namecheap Top-Up — $50' ); ?>" target="_blank" rel="noopener" class="ncu-btn ncu-btn--ghost ncu-btn--block">অর্ডার করুন</a>
            </div>
        </div>
    </div>
</section>

<!-- ============ ORDER FORM ============ -->
<section class="ncu-section ncu-section--alt" id="order">
    <div class="ncu-container ncu-narrow">
        <div class="ncu-form-wrap">
            <header class="ncu-form-head">
                <span class="ncu-form-ic">📋</span>
                <div>
                    <h2 class="ncu-h2">অর্ডার ফরম</h2>
                    <p class="ncu-muted">bKash পেমেন্ট নম্বর — Send Money করুন: <strong><?php echo esc_html( $bkash ); ?></strong></p>
                </div>
            </header>

            <form id="ncu-order" class="ncu-form" novalidate>
                <div class="ncu-form-row">
                    <label>Namecheap Email *<input type="email" name="nc_email" required></label>
                    <label>Namecheap Username *<input type="text" name="nc_user" required></label>
                </div>
                <div class="ncu-form-row">
                    <label>Top-Up Amount (USD) *<input type="number" name="nc_usd" min="1" required></label>
                    <label>BDT পরিমাণ<input type="text" name="nc_bdt" readonly placeholder="—"></label>
                </div>
                <label>Backup Code (Optional)<input type="text" name="nc_backup"></label>
                <div class="ncu-form-row">
                    <label>bKash Transaction ID *<input type="text" name="nc_txn" required></label>
                    <label>মোবাইল নম্বর *<input type="tel" name="nc_phone" required></label>
                </div>
                <button type="submit" class="ncu-btn ncu-btn--primary ncu-btn--block">📤 অর্ডার সাবমিট করুন — WhatsApp-এ যাবে</button>
                <div class="ncu-form-ok" hidden>
                    <h3>✅ অর্ডার সফলভাবে সাবমিট হয়েছে!</h3>
                    <p>WhatsApp নোটিফিকেশন পাঠানো হয়েছে।</p>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- ============ REVIEWS ============ -->
<section class="ncu-section">
    <div class="ncu-container">
        <div class="ncu-block-head">
            <h2 class="ncu-h2">রিয়েল ক্লায়েন্ট রিভিউ</h2>
        </div>
        <div class="ncu-reviews">
            <article class="ncu-review">
                <header><span class="ncu-av ncu-av--lg">র</span><div><strong>রাকিবুল ইসলাম</strong><span class="ncu-stars">★★★★★</span></div></header>
                <p>"অসাধারণ সার্ভিস! মাত্র ১৫ মিনিটে ৳50 যোগ হয়ে গেল।"</p>
            </article>
            <article class="ncu-review">
                <header><span class="ncu-av ncu-av--lg">স</span><div><strong>সাব্বির আহমেদ</strong><span class="ncu-stars">★★★★★</span></div></header>
                <p>"আবদীন ভাই খুবই প্রফেশনাল। কোনো এক্সট্রা চার্জ নেই।"</p>
            </article>
        </div>
    </div>
</section>

<!-- ============ FAQ ============ -->
<section class="ncu-section ncu-section--alt">
    <div class="ncu-container ncu-narrow">
        <div class="ncu-block-head">
            <h2 class="ncu-h2">Frequently Asked Questions</h2>
        </div>
        <div class="ncu-faq">
            <details><summary>বাংলাদেশ থেকে কি Namecheap Top-Up করা যায়?</summary><p>হ্যাঁ, আমাদের মাধ্যমে bKash বা Nagad দিয়ে সহজেই করা যায়।</p></details>
            <details><summary>আমার Namecheap Password দিতে হবে?</summary><p>না, পাসওয়ার্ড দেওয়ার প্রয়োজন নেই। শুধু ইমেইল বা Username দিলেই কাজ হয়।</p></details>
            <details><summary>ডেলিভারি সময় কত?</summary><p>সাধারণত পেমেন্ট ভেরিফিকেশনের পর ৫–৩০ মিনিট।</p></details>
            <details><summary>পেমেন্ট ব্যর্থ হলে রিফান্ড পাবো?</summary><p>হ্যাঁ, যেকোনো কারণে টপ-আপ ব্যর্থ হলে ১০০% রিফান্ড।</p></details>
        </div>
    </div>
</section>

<!-- ============ FINAL CTA ============ -->
<section class="ncu-section ncu-cta-section">
    <div class="ncu-container ncu-narrow ncu-center">
        <h2 class="ncu-h2">এখনই শুরু করুন! 🚀</h2>
        <p class="ncu-lead">আজই অর্ডার করে ৫–৩০ মিনিটেই Namecheap ব্যালেন্স যোগ করুন।</p>
        <div class="ncu-hero__cta ncu-center">
            <a href="#order" class="ncu-btn ncu-btn--primary">📋 এখনই অর্ডার করুন</a>
            <a href="https://wa.me/<?php echo esc_attr( $wa ); ?>" target="_blank" rel="noopener" class="ncu-btn ncu-btn--ghost">💬 WhatsApp করুন</a>
        </div>
    </div>
</section>

</main>

<style>
:root{
  --ncu-bg:#070a14; --ncu-bg-2:#0d1326; --ncu-panel:#121a30; --ncu-line:rgba(255,255,255,.08);
  --ncu-text:#e6ecf5; --ncu-muted:#8a96b0; --ncu-accent:#22d3ee; --ncu-accent-2:#a78bfa;
  --ncu-amber:#fbbf24; --ncu-emerald:#34d399; --ncu-pink:#f472b6;
  --ncu-radius:18px;
}
.ncu-main{background:var(--ncu-bg);color:var(--ncu-text);font-family:var(--font-sans, 'Hind Siliguri','Noto Sans Bengali',system-ui,-apple-system,sans-serif);line-height:var(--lh-relaxed,1.65)}
.ncu-container{max-width:1200px;margin:0 auto;padding:0 24px}
.ncu-narrow{max-width:920px}
.ncu-center{text-align:center}
.ncu-section{padding:80px 0;position:relative}
.ncu-section--alt{background:linear-gradient(180deg,#0a0f1f 0%,#0d1326 100%)}
.ncu-muted{color:var(--ncu-muted);font-size:14px}
.ncu-eyebrow{display:inline-block;font-family:ui-monospace,monospace;color:var(--ncu-accent);font-size:13px;letter-spacing:.05em;margin-bottom:8px}
.ncu-h2{font-size:clamp(26px,3.6vw,40px);font-weight:800;letter-spacing:-.02em;margin:0 0 12px;line-height:1.15}
.ncu-lead{font-size:17px;color:#c5cfe2;margin:8px 0}
.ncu-block-head{text-align:center;max-width:760px;margin:0 auto 48px}

/* HERO */
.ncu-hero{position:relative;overflow:hidden;padding:96px 0 80px;border-bottom:1px solid var(--ncu-line)}
.ncu-hero__bg{position:absolute;inset:0;pointer-events:none;z-index:0}
.ncu-orb{position:absolute;border-radius:50%;filter:blur(110px);opacity:.55}
.ncu-orb--a{width:520px;height:520px;background:#22d3ee;top:-160px;left:-120px}
.ncu-orb--b{width:480px;height:480px;background:#a78bfa;bottom:-160px;right:-100px}
.ncu-grid{position:absolute;inset:0;background-image:linear-gradient(rgba(255,255,255,.04) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.04) 1px,transparent 1px);background-size:48px 48px;mask-image:radial-gradient(ellipse at center,#000 30%,transparent 75%)}
.ncu-hero__inner{position:relative;z-index:1;text-align:center;max-width:880px;margin:0 auto}
.ncu-pill{display:inline-flex;align-items:center;gap:8px;padding:7px 16px;border-radius:999px;background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.3);color:var(--ncu-accent);font-size:13px;font-weight:600;margin-bottom:24px}
.ncu-pill__dot{width:8px;height:8px;border-radius:50%;background:var(--ncu-emerald);box-shadow:0 0 0 4px rgba(52,211,153,.25);animation:ncu-pulse 1.8s ease-in-out infinite}
@keyframes ncu-pulse{0%,100%{box-shadow:0 0 0 4px rgba(52,211,153,.25)}50%{box-shadow:0 0 0 10px rgba(52,211,153,0)}}
.ncu-hero__title{font-size:clamp(40px,6.5vw,72px);font-weight:900;letter-spacing:-.03em;margin:0 0 16px;line-height:1.05}
.ncu-hero__title em{font-style:normal;background:linear-gradient(135deg,var(--ncu-accent),var(--ncu-accent-2));-webkit-background-clip:text;background-clip:text;color:transparent}
.ncu-hero__sub-title{display:inline-block;font-size:.65em;color:#cbd5e1;font-weight:700}
.ncu-hero__desc{font-size:18px;color:#c5cfe2;max-width:640px;margin:0 auto 36px}
.ncu-hero__cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;max-width:760px;margin:0 auto 32px}
.ncu-hcard{background:rgba(18,26,48,.7);border:1px solid var(--ncu-line);backdrop-filter:blur(10px);border-radius:var(--ncu-radius);padding:22px 18px;text-align:center}
.ncu-hcard__label{display:block;font-size:11px;letter-spacing:.12em;color:var(--ncu-muted);font-weight:700;margin-bottom:10px}
.ncu-hcard__val{display:block;font-size:34px;font-weight:800;line-height:1;margin-bottom:6px}
.ncu-hcard__val small{font-size:18px;opacity:.7}
.ncu-hcard__hint{display:block;font-size:12px;color:var(--ncu-muted)}
.ncu-c-amber{color:var(--ncu-amber)}.ncu-c-emerald{color:var(--ncu-emerald)}.ncu-c-pink{color:var(--ncu-pink)}
.ncu-hero__stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;max-width:760px;margin:0 auto 36px;padding:20px;background:rgba(255,255,255,.03);border:1px solid var(--ncu-line);border-radius:var(--ncu-radius)}
.ncu-hero__stats>div{text-align:center}
.ncu-hero__stats strong{display:block;font-size:22px;font-weight:800;color:var(--ncu-accent)}
.ncu-hero__stats span{display:block;font-size:12px;color:var(--ncu-muted);margin-top:4px}
.ncu-hero__cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap}

/* BUTTONS */
.ncu-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 26px;border-radius:12px;font-weight:700;font-size:15px;text-decoration:none;border:1px solid transparent;cursor:pointer;transition:transform .15s ease,box-shadow .15s ease,background .15s ease}
.ncu-btn--primary{background:linear-gradient(135deg,var(--ncu-accent),var(--ncu-accent-2));color:#0b1020;box-shadow:0 8px 24px -8px rgba(34,211,238,.55)}
.ncu-btn--primary:hover{transform:translateY(-2px);box-shadow:0 14px 30px -10px rgba(34,211,238,.7)}
.ncu-btn--ghost{background:rgba(255,255,255,.05);color:var(--ncu-text);border-color:var(--ncu-line)}
.ncu-btn--ghost:hover{background:rgba(255,255,255,.1);transform:translateY(-2px)}
.ncu-btn--block{display:flex;width:100%;margin-top:18px}

/* LIVE */
.ncu-live-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:32px}
.ncu-live{background:var(--ncu-panel);border:1px solid var(--ncu-line);border-radius:var(--ncu-radius);padding:24px;text-align:center}
.ncu-live span{display:block;color:var(--ncu-muted);font-size:13px;margin-bottom:8px}
.ncu-live strong{font-size:32px;color:var(--ncu-accent);font-weight:800}
.ncu-spend{background:var(--ncu-panel);border:1px solid var(--ncu-line);border-radius:var(--ncu-radius);padding:28px}
.ncu-spend h3{margin:0 0 16px;font-size:18px}
.ncu-spend__row{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:24px}
.ncu-spend__row>div{padding:16px;background:rgba(255,255,255,.03);border-radius:12px;text-align:center}
.ncu-spend__row span{display:block;color:var(--ncu-muted);font-size:12px;margin-bottom:6px}
.ncu-spend__row strong{font-size:22px;color:var(--ncu-emerald)}
.ncu-spend h4{margin:0 0 12px;font-size:14px;color:var(--ncu-muted);text-transform:uppercase;letter-spacing:.08em}
.ncu-activity{list-style:none;padding:0;margin:0}
.ncu-activity li{display:flex;align-items:center;gap:14px;padding:12px 14px;background:rgba(255,255,255,.03);border-radius:12px;margin-bottom:8px}
.ncu-activity li div{flex:1}
.ncu-activity strong{display:block;font-size:15px}
.ncu-activity small{color:var(--ncu-muted);font-size:12px}
.ncu-activity b{color:var(--ncu-amber);font-size:16px;font-weight:700}
.ncu-av{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--ncu-accent),var(--ncu-accent-2));display:inline-flex;align-items:center;justify-content:center;font-weight:700;color:#0b1020;font-size:15px}
.ncu-av--lg{width:46px;height:46px;font-size:18px}

/* CALCULATOR */
.ncu-calc{background:linear-gradient(180deg,var(--ncu-panel),#0e1428);border:1px solid var(--ncu-line);border-radius:24px;padding:36px;box-shadow:0 30px 80px -40px rgba(0,0,0,.6)}
.ncu-calc header{text-align:center;margin-bottom:28px}
.ncu-calc__grid{display:grid;grid-template-columns:1fr auto 1fr;gap:16px;align-items:end;margin-bottom:18px}
.ncu-calc__arrow{font-size:24px;color:var(--ncu-accent);padding-bottom:14px}
.ncu-calc label{display:block;font-size:13px;color:var(--ncu-muted);font-weight:600;margin-bottom:8px}
.ncu-input{display:flex;align-items:center;background:rgba(255,255,255,.04);border:1px solid var(--ncu-line);border-radius:12px;padding:0 14px;transition:border-color .15s}
.ncu-input:focus-within{border-color:var(--ncu-accent)}
.ncu-input span{color:var(--ncu-muted);font-weight:700;margin-right:8px}
.ncu-input input{flex:1;background:none;border:0;outline:none;color:var(--ncu-text);font-size:20px;font-weight:700;padding:14px 0;width:100%}
.ncu-presets{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:12px 0 18px}
.ncu-presets span{font-size:12px;color:var(--ncu-muted);margin-right:4px}
.ncu-presets button{padding:8px 14px;border-radius:999px;background:rgba(255,255,255,.04);border:1px solid var(--ncu-line);color:var(--ncu-text);font-weight:600;font-size:13px;cursor:pointer;transition:all .15s}
.ncu-presets button:hover,.ncu-presets button.is-active{background:var(--ncu-accent);color:#0b1020;border-color:var(--ncu-accent)}
.ncu-comm input{width:100%;background:rgba(255,255,255,.04);border:1px solid var(--ncu-line);border-radius:12px;padding:12px 14px;color:var(--ncu-text);font-size:16px;font-weight:700;outline:none}
.ncu-break{margin:20px 0;border:1px dashed var(--ncu-line);border-radius:14px;padding:8px}
.ncu-break>div{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;border-radius:10px}
.ncu-break>div+div{margin-top:4px}
.ncu-break span{font-weight:700}
.ncu-break small{display:block;font-size:11px;color:var(--ncu-muted)}
.ncu-break strong{font-size:18px;color:var(--ncu-amber)}
.ncu-break--total{background:linear-gradient(135deg,rgba(34,211,238,.12),rgba(167,139,250,.12));border:1px solid rgba(34,211,238,.25)}
.ncu-break--total strong{font-size:22px;color:var(--ncu-accent)}

/* FEATURES */
.ncu-feature-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
.ncu-feature{background:var(--ncu-panel);border:1px solid var(--ncu-line);border-radius:var(--ncu-radius);padding:28px 22px;transition:transform .2s,border-color .2s}
.ncu-feature:hover{transform:translateY(-4px);border-color:rgba(34,211,238,.4)}
.ncu-feature__ic{width:54px;height:54px;border-radius:14px;background:linear-gradient(135deg,rgba(34,211,238,.18),rgba(167,139,250,.18));display:flex;align-items:center;justify-content:center;font-size:24px;margin-bottom:16px}
.ncu-feature h3{margin:0 0 8px;font-size:17px}
.ncu-feature p{margin:0;color:var(--ncu-muted);font-size:14px}

/* PRICING */
.ncu-pricing{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;max-width:980px;margin:0 auto}
.ncu-price{position:relative;background:var(--ncu-panel);border:1px solid var(--ncu-line);border-radius:20px;padding:32px 26px;text-align:center;transition:transform .2s}
.ncu-price:hover{transform:translateY(-4px)}
.ncu-price--featured{background:linear-gradient(180deg,rgba(34,211,238,.08),rgba(167,139,250,.06));border-color:rgba(34,211,238,.45);transform:scale(1.04)}
.ncu-price__badge{position:absolute;top:-12px;left:50%;transform:translateX(-50%);background:linear-gradient(135deg,var(--ncu-accent),var(--ncu-accent-2));color:#0b1020;padding:6px 14px;border-radius:999px;font-size:12px;font-weight:700;letter-spacing:.04em}
.ncu-price__tier{display:block;font-size:13px;color:var(--ncu-muted);letter-spacing:.1em;text-transform:uppercase;margin-bottom:8px;font-weight:700}
.ncu-price__usd{font-size:38px;font-weight:900;color:var(--ncu-accent);margin-bottom:8px}
.ncu-price__bdt{font-size:15px;color:#cbd5e1;margin-bottom:8px}
.ncu-price__bdt strong{font-size:22px;color:var(--ncu-text)}

/* FORM */
.ncu-form-wrap{background:var(--ncu-panel);border:1px solid var(--ncu-line);border-radius:24px;padding:36px;box-shadow:0 30px 80px -40px rgba(0,0,0,.6)}
.ncu-form-head{display:flex;gap:18px;align-items:flex-start;margin-bottom:28px;padding-bottom:24px;border-bottom:1px solid var(--ncu-line)}
.ncu-form-ic{font-size:28px;width:54px;height:54px;border-radius:14px;background:linear-gradient(135deg,rgba(34,211,238,.2),rgba(167,139,250,.2));display:flex;align-items:center;justify-content:center;flex-shrink:0}
.ncu-form-head h2{margin:0 0 4px;font-size:24px}
.ncu-form label{display:block;font-size:13px;color:var(--ncu-muted);font-weight:600;margin-bottom:14px}
.ncu-form input{display:block;width:100%;background:rgba(255,255,255,.04);border:1px solid var(--ncu-line);border-radius:12px;padding:13px 16px;color:var(--ncu-text);font-size:15px;margin-top:6px;outline:none;transition:border-color .15s}
.ncu-form input:focus{border-color:var(--ncu-accent)}
.ncu-form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.ncu-form-ok{margin-top:20px;padding:20px;border-radius:14px;background:rgba(52,211,153,.1);border:1px solid rgba(52,211,153,.3);text-align:center}
.ncu-form-ok h3{margin:0 0 6px;color:var(--ncu-emerald)}
.ncu-form-ok p{margin:0;color:var(--ncu-muted)}

/* REVIEWS */
.ncu-reviews{display:grid;grid-template-columns:repeat(2,1fr);gap:20px;max-width:880px;margin:0 auto}
.ncu-review{background:var(--ncu-panel);border:1px solid var(--ncu-line);border-radius:var(--ncu-radius);padding:26px}
.ncu-review header{display:flex;gap:14px;align-items:center;margin-bottom:14px}
.ncu-review strong{display:block;font-size:15px}
.ncu-stars{color:var(--ncu-amber);font-size:14px;letter-spacing:.05em}
.ncu-review p{margin:0;color:#cbd5e1;font-style:italic;line-height:1.7}

/* FAQ */
.ncu-faq details{background:var(--ncu-panel);border:1px solid var(--ncu-line);border-radius:14px;margin-bottom:12px;overflow:hidden}
.ncu-faq summary{padding:18px 22px;cursor:pointer;font-weight:700;font-size:16px;list-style:none;display:flex;justify-content:space-between;align-items:center;gap:14px}
.ncu-faq summary::-webkit-details-marker{display:none}
.ncu-faq summary::after{content:'+';color:var(--ncu-accent);font-size:22px;font-weight:300;transition:transform .2s}
.ncu-faq details[open] summary::after{transform:rotate(45deg)}
.ncu-faq p{margin:0;padding:0 22px 22px;color:#cbd5e1;line-height:1.7}

/* CTA SECTION */
.ncu-cta-section{background:linear-gradient(135deg,rgba(34,211,238,.1),rgba(167,139,250,.1));border-top:1px solid var(--ncu-line);border-bottom:1px solid var(--ncu-line)}

/* RESPONSIVE */
@media (max-width:880px){
  .ncu-hero__cards,.ncu-live-grid,.ncu-feature-grid,.ncu-pricing,.ncu-reviews,.ncu-form-row,.ncu-spend__row{grid-template-columns:1fr 1fr}
  .ncu-hero__stats{grid-template-columns:repeat(2,1fr)}
  .ncu-calc__grid{grid-template-columns:1fr;gap:8px}
  .ncu-calc__arrow{transform:rotate(90deg);text-align:center;padding:0}
  .ncu-price--featured{transform:none}
  .ncu-section{padding:60px 0}
  .ncu-calc,.ncu-form-wrap,.ncu-spend{padding:24px}
}
@media (max-width:560px){
  .ncu-hero__cards,.ncu-live-grid,.ncu-feature-grid,.ncu-pricing,.ncu-reviews,.ncu-form-row,.ncu-spend__row,.ncu-hero__stats{grid-template-columns:1fr}
  .ncu-hero{padding:64px 0 48px}
  .ncu-section{padding:48px 0}
}
</style>

<script>
(function(){
  var RATE = <?php echo wp_json_encode( $rate ); ?>;
  var WA   = <?php echo wp_json_encode( $wa ); ?>;
  var usd=document.getElementById('ncu-usd'),bdt=document.getElementById('ncu-bdt'),
      comm=document.getElementById('ncu-comm'),base=document.getElementById('ncu-base'),
      ca=document.getElementById('ncu-comm-amt'),cl=document.getElementById('ncu-comm-lbl'),
      tot=document.getElementById('ncu-total'),tl=document.getElementById('ncu-total-lbl'),
      wa=document.getElementById('ncu-wa-link');
  function bn(n){var d=['০','১','২','৩','৪','৫','৬','৭','৮','৯'];return String(n).replace(/\d/g,function(x){return d[+x]});}
  function fmt(n){return Math.round(n).toLocaleString('en-IN')}
  function calc(){
    var u=parseFloat(usd.value)||0,c=parseFloat(comm.value)||0;
    var b=u*RATE,cm=b*c/100,t=b+cm;
    bdt.value=fmt(b);
    base.textContent=bn(fmt(b))+' ৳';
    cl.textContent=c+'% × বেস';
    ca.textContent=bn(fmt(cm))+' ৳';
    tl.textContent='৳'+u+' @ '+bn(fmt(RATE))+' ৳/USD';
    tot.textContent=bn(fmt(t))+' ৳';
    var msg='আমি Namecheap Top-Up করতে চাই।\n\n• পরিমাণ: $'+u+' USD\n• রেট: '+RATE+' ৳/USD\n• বেস: '+fmt(b)+' ৳\n• কমিশন ('+c+'%): '+fmt(cm)+' ৳\n• মোট পেমেন্ট: '+fmt(t)+' ৳\n\nঅর্ডার কনফার্ম করুন।';
    if(wa) wa.href='https://wa.me/'+WA+'?text='+encodeURIComponent(msg);
    /* sync to order form */
    var of=document.querySelector('#ncu-order [name="nc_usd"]'),ob=document.querySelector('#ncu-order [name="nc_bdt"]');
    if(of && !of.value) of.placeholder=u;
    if(ob) ob.value=fmt(t)+' ৳';
  }
  document.querySelectorAll('[data-usd]').forEach(function(b){b.addEventListener('click',function(){usd.value=b.dataset.usd;document.querySelectorAll('[data-usd]').forEach(function(x){x.classList.remove('is-active')});b.classList.add('is-active');calc()})});
  document.querySelectorAll('[data-comm]').forEach(function(b){b.addEventListener('click',function(){comm.value=b.dataset.comm;document.querySelectorAll('[data-comm]').forEach(function(x){x.classList.remove('is-active')});b.classList.add('is-active');calc()})});
  if(usd) usd.addEventListener('input',calc);
  if(comm) comm.addEventListener('input',calc);
  calc();

  /* Order form -> WhatsApp */
  var form=document.getElementById('ncu-order');
  if(form){
    form.addEventListener('submit',function(e){
      e.preventDefault();
      var f=form;
      var data={
        email:f.nc_email.value.trim(),user:f.nc_user.value.trim(),
        usd:parseFloat(f.nc_usd.value)||0,backup:f.nc_backup.value.trim(),
        txn:f.nc_txn.value.trim(),phone:f.nc_phone.value.trim()
      };
      if(!data.email||!data.user||!data.usd||!data.txn||!data.phone){alert('সব * চিহ্নিত ফিল্ড পূরণ করুন।');return;}
      var b=data.usd*RATE;
      var msg='*🆕 নতুন Namecheap Top-Up অর্ডার*\n\n'
        +'📧 Email: '+data.email+'\n'
        +'👤 Username: '+data.user+'\n'
        +'💵 Amount: $'+data.usd+' USD\n'
        +'💰 BDT: ৳'+fmt(b)+'\n'
        +(data.backup?'🔑 Backup: '+data.backup+'\n':'')
        +'🧾 TxnID: '+data.txn+'\n'
        +'📞 মোবাইল: '+data.phone;
      window.open('https://wa.me/'+WA+'?text='+encodeURIComponent(msg),'_blank','noopener');
      form.querySelector('.ncu-form-ok').hidden=false;
    });
  }
})();
</script>

<?php get_footer();
