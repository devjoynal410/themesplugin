<?php
/**
 * 🔍 Static fallback scanner — WP runtime ছাড়াই দ্রুত যাচাই করে যে
 * referral সংশ্লিষ্ট সোর্স কোডে কোথাও frontend-bound email echo নেই।
 *
 * রুল:
 *   - shortcode/render context-এ `$user->user_email` বা `_po_email`-এর
 *     ভ্যালু এমনভাবে ব্যবহার নেই যা সরাসরি markup-এ যেতে পারে।
 *   - exception: server-side wp_mail() recipient (লজিক্যাল usage) এবং
 *     epbd_ref_can_view_mapping() গেটের ভেতরে থাকা admin-only echo।
 *
 * Exit-code 0 = pass, 1 = fail. CI lint-and-static job থেকে চলে।
 */
$root = dirname( __DIR__ );
$targets = array(
    $root . '/inc/epbd-referral.php',
    $root . '/inc/epbd-referral-clicks.php',
    $root . '/inc/epbd-referral-privacy-test.php',
);

$bad_patterns = array(
    // shortcode/template context-এ echo/print user_email বা _po_email
    '/\becho\s+[^;]*\b(user_email|_po_email|po_email|masked_email|buyer_email)\b/i',
    '/<\?=\s*[^?]*\b(user_email|_po_email|masked_email|buyer_email)\b/i',
    // mailto: link হার্ডকোডেড user data সহ
    '/href\s*=\s*[\'"]mailto:[^\'"]*\$/i',
);

$ignore_lines = array(
    // ✅ allowed — admin gate-এর ভেতর
    'epbd_ref_can_view_mapping',
    // ✅ allowed — server-side wp_mail
    'wp_mail(',
    // ✅ allowed — comment / docblock
    '* ',
);

$fail   = 0;
$report = array();

foreach ( $targets as $file ) {
    if ( ! is_file( $file ) ) continue;
    $lines = file( $file );
    foreach ( $lines as $i => $line ) {
        // ignore comments
        $trim = ltrim( $line );
        if ( $trim === '' || $trim[0] === '*' || strpos( $trim, '//' ) === 0 || strpos( $trim, '#' ) === 0 ) {
            continue;
        }
        // allow-list — same line
        $skip = false;
        foreach ( $ignore_lines as $allow ) {
            if ( stripos( $line, $allow ) !== false ) { $skip = true; break; }
        }
        // allow-list — কাছাকাছি (পূর্ববর্তী ৬ লাইন) gate চেক থাকলে safe।
        if ( ! $skip ) {
            $start = max( 0, $i - 6 );
            for ( $j = $start; $j < $i; $j++ ) {
                if ( stripos( $lines[ $j ], 'epbd_ref_can_view_mapping' ) !== false ) {
                    $skip = true; break;
                }
            }
        }
        if ( $skip ) continue;

        foreach ( $bad_patterns as $rx ) {
            if ( preg_match( $rx, $line ) ) {
                $report[] = sprintf( '%s:%d  %s', basename( $file ), $i + 1, rtrim( $line ) );
                $fail++;
                break;
            }
        }
    }
}

if ( $fail ) {
    fwrite( STDERR, "❌ Static scan FAIL — সম্ভাব্য email echo:\n" );
    foreach ( $report as $r ) { fwrite( STDERR, "  $r\n" ); }
    exit( 1 );
}
echo "✅ Static scan PASS — কোনো suspicious email echo পাওয়া যায়নি।\n";
exit( 0 );
