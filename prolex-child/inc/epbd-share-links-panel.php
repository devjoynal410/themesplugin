<?php
/**
 * Themes Plugin — Share Links Panel (Referrals admin page)
 *
 * Renders a clean list of ?ref= referral links (current admin + all admins
 * with a generated code) and ?rv= review attribution links (every review
 * defined in the landing _config.php), each with a 'Copy' button so the
 * site owner can share or smoke-test them quickly.
 *
 * Priority 2 — appears right after the Theme Update Status panel (priority 1)
 * and above the Review ROI table.
 *
 * @package PixelPerfectChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One-time DB fix — `home` / `siteurl` options sometimes hold a stray space
 * (e.g. "https://Themes Plugin.net"), which leaks into every referral /
 * review link the site generates. Normalise the option permanently so
 * home_url() returns the correct host even without runtime filters.
 */
add_action( 'admin_init', 'epbd_fix_site_url_option_once' );
function epbd_fix_site_url_option_once() {
	foreach ( array( 'home', 'siteurl' ) as $opt ) {
		$cur = (string) get_option( $opt );
		if ( $cur === '' ) continue;
		$cleaned = str_replace( ' ', '', $cur );
		$parts   = wp_parse_url( $cleaned );
		if ( ! empty( $parts['host'] ) ) {
			$cleaned = str_replace( $parts['host'], strtolower( $parts['host'] ), $cleaned );
		}
		if ( $cleaned !== $cur ) {
			update_option( $opt, $cleaned );
		}
	}
}

/** Defensive cleaner — strips spaces + lowercases host on any URL string. */
function epbd_clean_url( $url ) {
	if ( ! is_string( $url ) || $url === '' ) return $url;
	$cleaned = str_replace( ' ', '', $url );
	$parts   = wp_parse_url( $cleaned );
	if ( ! empty( $parts['host'] ) ) {
		$cleaned = str_replace( $parts['host'], strtolower( $parts['host'] ), $cleaned );
	}
	return $cleaned;
}

add_action( 'epbd_referral_admin_after', 'epbd_render_share_links_panel', 2 );
function epbd_render_share_links_panel() {

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$home    = epbd_clean_url( trailingslashit( home_url( '/' ) ) );
	$ref_rows = array();

	// 1) Current admin's personal ?ref link (always first).
	$current = wp_get_current_user();
	if ( $current && $current->ID && function_exists( 'epbd_ref_code_for' ) ) {
		$code = epbd_ref_code_for( $current->ID );
		$ref_rows[] = array(
			'label' => $current->display_name . ' (আপনি)',
			'sub'   => $current->user_email,
			'url'   => epbd_clean_url( function_exists( 'epbd_ref_link' )
				? epbd_ref_link( $current->ID )
				: add_query_arg( 'ref', $code, $home ) ),
			'code'  => $code,
		);
	}

	// 2) All other users who already have a stored referral code.
	$users = get_users( array(
		'meta_key' => 'epbd_ref_code',
		'orderby'  => 'display_name',
		'order'    => 'ASC',
		'number'   => 50,
		'exclude'  => array( (int) ( $current->ID ?? 0 ) ),
	) );
	foreach ( $users as $u ) {
		if ( ! function_exists( 'epbd_ref_code_for' ) ) break;
		$code = epbd_ref_code_for( $u->ID );
		$ref_rows[] = array(
			'label' => $u->display_name,
			'sub'   => $u->user_email,
			'url'   => epbd_clean_url( function_exists( 'epbd_ref_link' )
				? epbd_ref_link( $u->ID )
				: add_query_arg( 'ref', $code, $home ) ),
			'code'  => $code,
		);
	}

	// 3) Review attribution links.
	$rv_rows = array();
	if ( function_exists( 'epbd_review_get_list' ) ) {
		$reviews   = epbd_review_get_list();
		$clicks    = (array) get_option( 'epbd_review_clicks', array() );
		foreach ( $reviews as $rv ) {
			$id  = $rv['id'];
			$rv_rows[] = array(
				'id'     => $id,
				'name'   => $rv['name'] ?: $id,
				'role'   => $rv['role'] ?: '',
				'url'    => epbd_clean_url( add_query_arg( 'rv', $id, $home ) ),
				'clicks' => isset( $clicks[ $id ] ) ? (int) $clicks[ $id ] : 0,
			);
		}
	}

	// ----- Render -----
	$copy_btn = function ( $url ) {
		$esc = esc_attr( $url );
		return '<button type="button" class="button button-small epbd-copy-link" data-copy="' . $esc . '" title="Copy URL">📋 Copy</button>';
	};

	// Build three shareable message variants (both / ref / rv only) so a toggle
	// can switch what the Copy + Format-test buttons output.
	$site_name = trim( (string) get_bloginfo( 'name' ) );
	$norm = function ( array $lines ) {
		$lines = array_map( function ( $l ) {
			$l = str_replace( array( "\r\n", "\r" ), "\n", (string) $l );
			$l = preg_replace( '/[ \t]+/', ' ', $l );
			return rtrim( $l );
		}, $lines );
		return trim( implode( "\n", $lines ) );
	};
	$ref_block = function () use ( $ref_rows ) {
		$out = array( '🤝 Referral links:' );
		foreach ( $ref_rows as $r ) {
			$out[] = '• ' . trim( $r['label'] ) . ' [' . trim( $r['code'] ) . ']: ' . trim( $r['url'] );
		}
		return $out;
	};
	$rv_block = function () use ( $rv_rows ) {
		$out = array( '🛒 Review links:' );
		foreach ( $rv_rows as $r ) {
			$who   = trim( $r['name'] ) . ( $r['role'] ? ' — ' . trim( $r['role'] ) : '' );
			$out[] = '• ' . $who . ' [' . trim( $r['id'] ) . ']: ' . trim( $r['url'] );
		}
		return $out;
	};
	$build = function ( $include_ref, $include_rv ) use ( $site_name, $home, $ref_rows, $rv_rows, $ref_block, $rv_block, $norm ) {
		$lines = array( '🔗 ' . $site_name . ' — Share Links' );
		if ( $include_ref && ! empty( $ref_rows ) ) {
			$lines[] = '';
			$lines   = array_merge( $lines, $ref_block() );
		}
		if ( $include_rv && ! empty( $rv_rows ) ) {
			$lines[] = '';
			$lines   = array_merge( $lines, $rv_block() );
		}
		$lines[] = '';
		$lines[] = '— ' . trim( $home );
		return $norm( $lines );
	};
	$msgs = array(
		'both' => $build( true, true ),
		'ref'  => $build( true, false ),
		'rv'   => $build( false, true ),
	);
	$share_msg = $msgs['both']; // default for the static preview

	$tbl_open = '<table class="widefat striped" style="max-width:1040px;margin-top:8px"><thead><tr>';
	?>
	<div style="margin:18px 0 12px;padding:16px 18px;border:1px solid #c7d2fe;background:#eef2ff;border-radius:10px">
		<h2 style="margin:0 0 4px;font-size:16px">🔗 Share Links — Copy &amp; Test</h2>
		<p style="margin:0 0 12px;color:#334155">
			বর্তমান parent/child state অনুযায়ী active <code>?ref</code> referral এবং <code>?rv</code> review-link এর তালিকা। যেকোনোটার পাশের <strong>📋 Copy</strong> চেপে শেয়ার বা টেস্ট করুন।
		</p>

		<div class="epbd-share-tools" data-msgs="<?php echo esc_attr( wp_json_encode( $msgs ) ); ?>" data-mode="both">
			<div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin:0 0 8px;font-size:12px;color:#334155">
				<strong style="font-size:12px">Include:</strong>
				<label style="display:inline-flex;gap:4px;align-items:center;cursor:pointer">
					<input type="radio" name="epbd-share-mode" value="both" checked> Both
				</label>
				<label style="display:inline-flex;gap:4px;align-items:center;cursor:pointer">
					<input type="radio" name="epbd-share-mode" value="ref"> Only <code>?ref</code>
				</label>
				<label style="display:inline-flex;gap:4px;align-items:center;cursor:pointer">
					<input type="radio" name="epbd-share-mode" value="rv"> Only <code>?rv</code>
				</label>
				<span style="color:#64748b">— সব বোতাম + preview এই mode অনুযায়ী আপডেট হবে।</span>
			</div>
			<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0 0 10px">
				<button type="button" class="button button-primary epbd-copy-link epbd-share-copy"
					data-copy-json="<?php echo esc_attr( wp_json_encode( $share_msg ) ); ?>"
					title="Copy the message for the current mode">
					📨 Copy message
				</button>
				<button type="button" class="button epbd-copy-test epbd-share-test"
					data-copy-json="<?php echo esc_attr( wp_json_encode( $share_msg ) ); ?>"
					title="Copy + read back from clipboard with every space/newline marked">
					🧪 Copy format test
				</button>
				<span style="color:#475569;font-size:12px">এক ক্লিকেই chat / email-এ পেস্ট করার মতো formatted message কপি হবে।</span>
			</div>
		</div>
		<div class="epbd-copy-test-out" style="display:none;margin:0 0 14px;max-width:1040px">
			<div style="display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:#475569;margin:0 0 6px">
				<span><strong>Chars:</strong> <span data-k="chars">0</span></span>
				<span><strong>Lines:</strong> <span data-k="lines">0</span></span>
				<span><strong>Spaces:</strong> <span data-k="spaces">0</span></span>
				<span><strong>Tabs:</strong> <span data-k="tabs">0</span></span>
				<span><strong>CRLF:</strong> <span data-k="crlf">0</span></span>
				<span><strong>Trailing-space lines:</strong> <span data-k="trail">0</span></span>
				<span><strong>Source:</strong> <span data-k="src">—</span></span>
			</div>
			<pre class="epbd-copy-test-view" style="margin:0;padding:10px 12px;background:#0f172a;color:#e2e8f0;border-radius:8px;font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px;line-height:1.55;white-space:pre-wrap;word-break:break-all;max-height:360px;overflow:auto"></pre>
			<p style="margin:6px 0 0;color:#64748b;font-size:11px">
				<span style="color:#64748b">·</span> = space &nbsp;
				<span style="color:#64748b">→</span> = tab &nbsp;
				<span style="color:#94a3b8">↵</span> = newline &nbsp;
				<span style="color:#f87171">␣</span> = trailing space &nbsp;
				<span style="color:#f87171">␍␊</span> = CRLF
			</p>
		</div>
		<details style="margin:0 0 14px;max-width:1040px" open>
			<summary style="cursor:pointer;color:#475569;font-size:12px">👁 Preview message <span class="epbd-share-meta" style="color:#94a3b8;margin-left:6px"></span></summary>
			<pre class="epbd-share-preview" style="margin:6px 0 0;padding:10px 12px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;line-height:1.5;white-space:pre-wrap;word-break:break-all"><?php echo esc_html( $share_msg ); ?></pre>
		</details>

		<h3 style="margin:14px 0 4px;font-size:14px">🤝 Referral links (<code>?ref=CODE</code>)</h3>
		<?php if ( empty( $ref_rows ) ) : ?>
			<p style="margin:6px 0;color:#64748b"><em>কোনো referral code তৈরি হয়নি।</em></p>
		<?php else : ?>
			<?php echo $tbl_open; ?>
				<th>User</th><th>Code</th><th>Link</th><th style="width:1%">Action</th><th style="width:1%">Open</th>
			</tr></thead><tbody>
			<?php foreach ( $ref_rows as $r ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $r['label'] ); ?></strong><br>
						<span style="color:#64748b;font-size:12px"><?php echo esc_html( $r['sub'] ); ?></span>
					</td>
					<td><code><?php echo esc_html( $r['code'] ); ?></code></td>
					<td><code style="font-size:12px;word-break:break-all"><?php echo esc_html( $r['url'] ); ?></code></td>
					<td><?php echo $copy_btn( $r['url'] ); ?></td>
					<td><a class="button button-small" target="_blank" href="<?php echo esc_url( $r['url'] ); ?>">↗ Open</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>

		<h3 style="margin:18px 0 4px;font-size:14px">🛒 Review attribution links (<code>?rv=ID</code>)</h3>
		<?php if ( empty( $rv_rows ) ) : ?>
			<p style="margin:6px 0;color:#b91c1c"><em>কোনো review পাওয়া যায়নি — child theme update হয়েছে কিনা উপরের status panel দেখুন।</em></p>
		<?php else : ?>
			<?php echo $tbl_open; ?>
				<th>Reviewer</th><th>ID</th><th>Link</th><th style="text-align:right;width:1%">Clicks</th><th style="width:1%">Action</th><th style="width:1%">Open</th>
			</tr></thead><tbody>
			<?php foreach ( $rv_rows as $r ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $r['name'] ); ?></strong>
						<?php if ( $r['role'] ) : ?>
							<br><span style="color:#64748b;font-size:12px"><?php echo esc_html( $r['role'] ); ?></span>
						<?php endif; ?>
					</td>
					<td><code><?php echo esc_html( $r['id'] ); ?></code></td>
					<td><code style="font-size:12px;word-break:break-all"><?php echo esc_html( $r['url'] ); ?></code></td>
					<td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:600;color:<?php echo $r['clicks'] ? '#15803d' : '#94a3b8'; ?>"><?php echo (int) $r['clicks']; ?></td>
					<td><?php echo $copy_btn( $r['url'] ); ?></td>
					<td><a class="button button-small" target="_blank" href="<?php echo esc_url( $r['url'] ); ?>">↗ Open</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
		<?php endif; ?>
	</div>

	<script>
	(function(){
		// ----- Mode toggle: Both / Only ?ref / Only ?rv -----
		var tools = document.querySelector('.epbd-share-tools');
		var msgs  = {};
		if (tools) {
			try { msgs = JSON.parse(tools.getAttribute('data-msgs') || '{}'); } catch(e) { msgs = {}; }
		}
		function metaFor(text) {
			text = String(text || '');
			var lines  = text.split('\n');
			return {
				chars:  text.length,
				lines:  lines.length,
				spaces: (text.match(/ /g)  || []).length,
				tabs:   (text.match(/\t/g) || []).length,
				crlf:   (text.match(/\r\n/g) || []).length,
				trail:  lines.filter(function(l){ return /[ \t]$/.test(l); }).length
			};
		}
		function setMode(mode) {
			if (!tools) return;
			if (!msgs[mode]) mode = 'both';
			tools.setAttribute('data-mode', mode);
			var text = String(msgs[mode] || '');
			var json = JSON.stringify(text);
			tools.querySelectorAll('[data-copy-json]').forEach(function(b){
				b.setAttribute('data-copy-json', json);
			});
			var pre = document.querySelector('.epbd-share-preview');
			if (pre) pre.textContent = text;
			var meta = metaFor(text);
			var metaEl = document.querySelector('.epbd-share-meta');
			if (metaEl) {
				metaEl.textContent = '(' + mode + ' · ' + meta.chars + ' chars, ' + meta.lines + ' lines, ' + meta.spaces + ' spaces, ' + meta.tabs + ' tabs, ' + meta.crlf + ' CRLF, ' + meta.trail + ' trailing)';
			}
			// If the format-test panel is already visible, re-render it for the new mode.
			var panel = document.querySelector('.epbd-copy-test-out');
			if (panel && panel.style.display !== 'none' && typeof epbdRenderFormat === 'function') {
				epbdRenderFormat(text, 'mode: ' + mode + ' (source)', panel);
			}
		}
		if (tools) {
			tools.addEventListener('change', function(e){
				var r = e.target.closest('input[name="epbd-share-mode"]');
				if (!r) return;
				setMode(r.value);
			});
			setMode('both');
		}

		document.addEventListener('click', function(e){
			var btn = e.target.closest('.epbd-copy-link');
			if (!btn) return;
			e.preventDefault();
			var url = '';
			var raw = btn.getAttribute('data-copy-json');
			if (raw) {
				try { url = JSON.parse(raw); } catch (err) { url = raw; }
			} else {
				url = btn.getAttribute('data-copy') || '';
			}
			// Normalize line endings so pasted output is identical everywhere.
			url = String(url).replace(/\r\n?/g, '\n');
			var done = function(ok){
				var orig = btn.dataset.orig || btn.innerHTML;
				btn.dataset.orig = orig;
				btn.innerHTML = ok ? '✅ Copied!' : '⚠️ Failed';
				btn.disabled = true;
				setTimeout(function(){ btn.innerHTML = orig; btn.disabled = false; }, 1400);
			};
			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(url).then(function(){ done(true); }, function(){ done(false); });
			} else {
				try {
					var ta = document.createElement('textarea');
					ta.value = url; ta.style.position='fixed'; ta.style.opacity='0';
					document.body.appendChild(ta); ta.select();
					document.execCommand('copy'); document.body.removeChild(ta);
					done(true);
				} catch(e) { done(false); }
			}
		});

		// 🧪 Copy format test — copies the message, then reads back from the clipboard
		// (where supported) and renders a character-by-character preview where every
		// space, tab, newline and trailing-space is visibly marked. Lets you verify
		// the clipboard text is exactly the clean format.
		function epbdRenderFormat(text, source, panel) {
			var spaces = (text.match(/ /g)  || []).length;
			var tabs   = (text.match(/\t/g) || []).length;
			var crlf   = (text.match(/\r\n/g) || []).length;
			var lines  = text.split(/\r\n|\n|\r/);
			var trail  = lines.filter(function(l){ return /[ \t]$/.test(l); }).length;
			var set = function(k, v){
				var el = panel.querySelector('[data-k="' + k + '"]');
				if (el) el.textContent = String(v);
			};
			set('chars', text.length);
			set('lines', lines.length);
			set('spaces', spaces);
			set('tabs', tabs);
			set('crlf', crlf);
			set('trail', trail);
			set('src', source);

			var esc = function(s){
				return s.replace(/[&<>]/g, function(c){
					return c === '&' ? '&amp;' : c === '<' ? '&lt;' : '&gt;';
				});
			};
			// Render: keep characters in place, swap whitespace for visible glyphs.
			var out = '';
			for (var i = 0; i < text.length; i++) {
				var ch = text[i];
				if (ch === '\r' && text[i+1] === '\n') {
					out += '<span style="color:#f87171">␍␊</span>\n';
					i++;
				} else if (ch === '\n') {
					// Mark trailing space on the line we just finished.
					if (i > 0 && (text[i-1] === ' ' || text[i-1] === '\t')) {
						// previous space already rendered; nothing extra.
					}
					out += '<span style="color:#94a3b8">↵</span>\n';
				} else if (ch === '\r') {
					out += '<span style="color:#f87171">␍</span>\n';
				} else if (ch === '\t') {
					out += '<span style="color:#64748b">→</span>';
				} else if (ch === ' ') {
					// Highlight if next char is newline/end (= trailing space).
					var next = text[i+1];
					var trailing = (next === undefined || next === '\n' || next === '\r');
					out += '<span style="color:' + (trailing ? '#f87171' : '#64748b') + '">' + (trailing ? '␣' : '·') + '</span>';
				} else {
					out += esc(ch);
				}
			}
			var view = panel.querySelector('.epbd-copy-test-view');
			if (view) view.innerHTML = out || '<em style="color:#94a3b8">(empty)</em>';
			panel.style.display = '';
		}

		document.addEventListener('click', function(e){
			var btn = e.target.closest('.epbd-copy-test');
			if (!btn) return;
			e.preventDefault();
			var raw = btn.getAttribute('data-copy-json');
			var text = '';
			try { text = raw ? JSON.parse(raw) : (btn.getAttribute('data-copy') || ''); }
			catch (err) { text = raw || ''; }
			text = String(text).replace(/\r\n?/g, '\n');

			var panel = btn.closest('div').parentNode.querySelector('.epbd-copy-test-out');
			if (!panel) return;

			var orig = btn.dataset.orig || btn.innerHTML;
			btn.dataset.orig = orig;
			btn.innerHTML = '⏳ Testing…';
			btn.disabled = true;
			var restore = function(label){
				btn.innerHTML = label || orig;
				btn.disabled = false;
				setTimeout(function(){ btn.innerHTML = orig; }, 1600);
			};

			var afterWrite = function(){
				// Try to read back from the clipboard so we verify what's actually there.
				if (navigator.clipboard && navigator.clipboard.readText) {
					navigator.clipboard.readText().then(function(roundtrip){
						epbdRenderFormat(roundtrip, 'clipboard (read-back)', panel);
						restore(roundtrip === text ? '✅ Match!' : '⚠️ Differs');
					}, function(){
						epbdRenderFormat(text, 'source (read-back blocked)', panel);
						restore('✅ Copied');
					});
				} else {
					epbdRenderFormat(text, 'source (no clipboard.readText)', panel);
					restore('✅ Copied');
				}
			};

			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(text).then(afterWrite, function(){
					epbdRenderFormat(text, 'source (clipboard write failed)', panel);
					restore('⚠️ Write failed');
				});
			} else {
				try {
					var ta = document.createElement('textarea');
					ta.value = text; ta.style.position='fixed'; ta.style.opacity='0';
					document.body.appendChild(ta); ta.select();
					document.execCommand('copy'); document.body.removeChild(ta);
				} catch(e) {}
				epbdRenderFormat(text, 'source (legacy copy)', panel);
				restore('✅ Copied');
			}
		});
	})();
	</script>
	<?php
}
