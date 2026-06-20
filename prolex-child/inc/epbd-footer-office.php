<?php
/**
 * EPBD Footer — Professional Office Address Block
 * Injects a polished multi-line office address into the footer contact tile,
 * fixes the dark/invisible WhatsApp button, and pulls all values from
 * theme_mods so the site owner can edit them in Customizer.
 *
 * @since prolex-child 1.6.100
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* ---------- Customizer: editable office fields ---------- */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'prolex_footer_office', array(
		'title'    => __( 'EPBD · Footer Office Address', 'prolex' ),
		'priority' => 162,
	) );

	/* Master toggle — hide entire footer contact tile */
	$wp_customize->add_setting( 'prolex_footer_contact_hide', array(
		'default'           => '1',
		'sanitize_callback' => function( $v ){ return $v ? '1' : '0'; },
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'prolex_footer_contact_hide', array(
		'label'       => __( 'Hide entire footer contact tile (email · address · support hours · WhatsApp/phone pill · Google Maps link)', 'prolex' ),
		'description' => __( 'Default ON — পুরো contact টাইল ফুটার থেকে hide হবে। Off করলে আবার দেখাবে।', 'prolex' ),
		'section'     => 'prolex_footer_office',
		'type'        => 'checkbox',
	) );

	$fields = array(
		'prolex_office_brand'    => array( 'EPBD · Themes Plugin',                          'Office brand / company line' ),
		'prolex_office_line1'    => array( 'হাজী মার্কেট, কলেজ রোড',                         'Address line 1 (street / building)' ),
		'prolex_office_line2'    => array( 'নালিতাবাড়ী পৌরসভা — ২১১০',                       'Address line 2 (area + postal code)' ),
		'prolex_office_district' => array( 'শেরপুর, ময়মনসিংহ',                                'District / division' ),
		'prolex_office_country'  => array( 'বাংলাদেশ',                                          'Country' ),
		'prolex_office_mapurl'   => array( 'https://maps.google.com/?q=Nalitabari+Sherpur+Bangladesh', 'Google Maps URL' ),
	);
	foreach ( $fields as $key => $meta ) {
		$wp_customize->add_setting( $key, array(
			'default'           => $meta[0],
			'sanitize_callback' => ( strpos( $key, 'mapurl' ) !== false ) ? 'esc_url_raw' : 'sanitize_text_field',
			'transport'         => 'refresh',
		) );
		$wp_customize->add_control( $key, array(
			'label'    => $meta[1],
			'section'  => 'prolex_footer_office',
			'type'     => ( strpos( $key, 'mapurl' ) !== false ) ? 'url' : 'text',
		) );
	}
} );

/* ---------- Customizer: Header presence (top WhatsApp pill) toggle ---------- */
add_action( 'customize_register', function ( $wp_customize ) {
	$wp_customize->add_section( 'prolex_header_presence', array(
		'title'    => __( 'EPBD · Header Presence Pill', 'prolex' ),
		'priority' => 161,
	) );
	$wp_customize->add_setting( 'prolex_header_presence_hide', array(
		'default'           => '1',
		'sanitize_callback' => function( $v ){ return $v ? '1' : '0'; },
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'prolex_header_presence_hide', array(
		'label'       => __( 'Hide header presence link everywhere (top WhatsApp pill — +880 1919-052411)', 'prolex' ),
		'description' => __( 'Default ON — সব ডিভাইসে hide। Off করলে নিচের "Hide on desktop only" সেটিং থেকে আলাদাভাবে desktop/mobile কন্ট্রোল করা যাবে।', 'prolex' ),
		'section'     => 'prolex_header_presence',
		'type'        => 'checkbox',
	) );
	$wp_customize->add_setting( 'prolex_header_presence_hide_desktop', array(
		'default'           => '0',
		'sanitize_callback' => function( $v ){ return $v ? '1' : '0'; },
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'prolex_header_presence_hide_desktop', array(
		'label'       => __( 'Hide on desktop only — keep visible on mobile (≤760px)', 'prolex' ),
		'description' => __( 'উপরের "Hide everywhere" off থাকলেই এই সেটিং কাজ করবে। On করলে শুধু desktop/tablet-এ pill hide হবে, মোবাইলে দেখাবে।', 'prolex' ),
		'section'     => 'prolex_header_presence',
		'type'        => 'checkbox',
	) );
} );

add_action( 'wp_head', function () {
	if ( is_admin() ) return;
	// v1.7.3 — masthead is opt-in (default off). Skip emitting hide-rules
	// that target classes which aren't even rendered, to keep CSS lean.
	if ( ! (int) get_theme_mod( 'epbd_clean_show_masthead', 0 ) ) return;
	$hide_all     = get_theme_mod( 'prolex_header_presence_hide', '1' ) === '1';
	$hide_desktop = get_theme_mod( 'prolex_header_presence_hide_desktop', '0' ) === '1';
	if ( ! $hide_all && ! $hide_desktop ) return;

	$css = '';
	if ( $hide_all ) {
		$css = '.epbd-mast__presence{display:none!important}';
	} elseif ( $hide_desktop ) {
		// Mirror header.php breakpoint (max-width:760px = mobile)
		$css = '@media(min-width:761px){.epbd-mast__presence{display:none!important}}';
	}
	echo '<style id="epbd-header-presence-hide">' . $css . '</style>';
}, 99 );

/* ---------- Customizer: Live ≤760px breakpoint preview ----------
 * Adds:
 *  (a) Controls-side button "≤760" that resizes the preview iframe to exactly 760px wide.
 *  (b) Preview-side floating badge showing current width + whether breakpoint = mobile/desktop.
 * ----------------------------------------------------------------- */
add_action( 'customize_controls_enqueue_scripts', function () {
	wp_add_inline_style( 'customize-controls', '
		#customize-footer-actions .preview-epbd760{position:relative}
		#customize-footer-actions .preview-epbd760::before{content:"760";position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-size:9px;font-weight:700;color:currentColor}
		#customize-footer-actions .preview-epbd760 .dashicons{visibility:hidden}
		#customize-footer-actions .preview-epbd760.active{color:#2271b1}
		#epbd-bp-slider{position:fixed;left:50%;bottom:54px;transform:translateX(-50%);z-index:500001;
			background:#1e1e1e;color:#fff;padding:8px 14px;border-radius:10px;
			display:flex;align-items:center;gap:10px;font:600 12px/1 system-ui,sans-serif;
			box-shadow:0 8px 24px rgba(0,0,0,.35);border:1px solid rgba(255,255,255,.08)}
		#epbd-bp-slider input[type=range]{width:220px;accent-color:#3b82f6;margin:0}
		#epbd-bp-slider input[type=number]{width:64px;padding:3px 6px;border-radius:6px;border:1px solid #444;background:#111;color:#fff;font:600 12px system-ui;text-align:center}
		#epbd-bp-slider .epbd-bp-label{opacity:.7;font-weight:500}
		#epbd-bp-slider .epbd-bp-tag{padding:2px 7px;border-radius:5px;font-size:10.5px;letter-spacing:.4px}
		#epbd-bp-slider .epbd-bp-tag.mobile{background:#16a34a;color:#fff}
		#epbd-bp-slider .epbd-bp-tag.desktop{background:#dc2626;color:#fff}
		#epbd-bp-slider button.epbd-bp-reset{background:transparent;border:1px solid #444;color:#fff;padding:3px 8px;border-radius:6px;cursor:pointer;font:600 11px system-ui}
		#epbd-bp-slider button.epbd-bp-reset:hover{border-color:#888}
		body.epbd-bp-collapsed #epbd-bp-slider{transform:translateX(-50%) translateY(120%);opacity:0;pointer-events:none;transition:.2s}
	' );
	wp_add_inline_script( 'customize-controls', '(function($){
		wp.customize.bind("ready", function(){
			var $devices = $("#customize-footer-actions .devices");
			if (!$devices.length) return;
			var $btn = $("<button>", {
				type: "button",
				"class": "preview preview-epbd760",
				"aria-label": "Preview at 760px (EPBD breakpoint)",
				title: "EPBD breakpoint — exactly 760px"
			}).html("<span class=\"dashicons dashicons-smartphone\"></span>");
			$devices.append($btn);
			function applyWidth(px){
				px = Math.max(320, Math.min(1920, parseInt(px,10)||760));
				$devices.find(".preview").removeClass("active");
				$btn.addClass("active");
				$("#customize-preview").css({"max-width":px+"px","margin":"0 auto","background":"#1e1e1e"});
				$("#customize-preview iframe").css({"width":px+"px","max-width":px+"px","margin":"0 auto","display":"block"});
				$("#epbd-bp-num").val(px);
				$("#epbd-bp-range").val(px);
				var mobile = px <= 760;
				$("#epbd-bp-tag").text(mobile ? "MOBILE ≤760" : "DESKTOP >760")
					.attr("class","epbd-bp-tag "+(mobile?"mobile":"desktop"));
				return px;
			}
			function resetWidth(){
				$btn.removeClass("active");
				$("#customize-preview").css({"max-width":"","margin":"","background":""});
				$("#customize-preview iframe").css({"width":"","max-width":"","margin":"","display":""});
			}
			$btn.on("click", function(){ applyWidth(760); });
			$devices.on("click", ".preview:not(.preview-epbd760)", resetWidth);

			// Floating slider panel
			var $panel = $(`
				<div id="epbd-bp-slider" role="group" aria-label="EPBD breakpoint slider">
					<span class="epbd-bp-label">EPBD bp</span>
					<input id="epbd-bp-range" type="range" min="320" max="1440" step="1" value="760">
					<input id="epbd-bp-num"   type="number" min="320" max="1920" step="1" value="760">
					<span class="epbd-bp-label">px</span>
					<span id="epbd-bp-tag" class="epbd-bp-tag mobile">MOBILE ≤760</span>
					<button type="button" class="epbd-bp-reset" title="Reset to default preview">Reset</button>
				</div>
			`).appendTo("body");
			$("#epbd-bp-range").on("input change", function(){ applyWidth(this.value); });
			$("#epbd-bp-num").on("input change", function(){ applyWidth(this.value); });
			$panel.find(".epbd-bp-reset").on("click", resetWidth);

			// Hide slider when collapsed sidebar (mobile customizer) — auto via CSS class on body
		});
	})(jQuery);' );
} );

add_action( 'customize_preview_init', function () {
	add_action( 'wp_footer', function () {
		?>
		<style id="epbd-bp-badge-css">
			#epbd-bp-badge{position:fixed;left:12px;bottom:12px;z-index:99999;
				background:rgba(15,23,42,.92);color:#fff;font:600 12px/1.2 system-ui,sans-serif;
				padding:8px 12px;border-radius:10px;box-shadow:0 6px 20px rgba(0,0,0,.25);
				display:flex;align-items:center;gap:8px;pointer-events:none;
				border:1px solid rgba(255,255,255,.1)}
			#epbd-bp-badge .epbd-bp-w{font-variant-numeric:tabular-nums;color:#93c5fd}
			#epbd-bp-badge .epbd-bp-tag{padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;letter-spacing:.5px}
			#epbd-bp-badge .epbd-bp-tag.mobile{background:#16a34a;color:#fff}
			#epbd-bp-badge .epbd-bp-tag.desktop{background:#dc2626;color:#fff}
		</style>
		<div id="epbd-bp-badge" aria-hidden="true">
			<span class="epbd-bp-w">--</span>
			<span class="epbd-bp-tag">…</span>
			<span style="opacity:.7;font-weight:500">EPBD bp 760</span>
		</div>
		<script id="epbd-bp-badge-js">(function(){
			var b = document.getElementById('epbd-bp-badge');
			if(!b) return;
			var w = b.querySelector('.epbd-bp-w'), t = b.querySelector('.epbd-bp-tag');
			function tick(){
				var px = window.innerWidth;
				w.textContent = px + 'px';
				var mobile = px <= 760;
				t.textContent = mobile ? 'MOBILE ≤760' : 'DESKTOP >760';
				t.className = 'epbd-bp-tag ' + (mobile ? 'mobile' : 'desktop');
			}
			tick();
			window.addEventListener('resize', tick, {passive:true});
		})();</script>
		<?php
	}, 999 );
} );

/* ---------- Render: replace .epbd-bento__contact-addr with rich block ---------- */
add_action( 'wp_footer', function () {
	if ( is_admin() ) return;

	/* If admin chose to hide the contact tile, output a single CSS rule and bail. */
	if ( get_theme_mod( 'prolex_footer_contact_hide', '1' ) === '1' ) {
		echo '<style id="epbd-office-hide">'
			. '.epbd-bento__tile--contact{display:none!important}'
			. '</style>';
		return;
	}

	$brand    = get_theme_mod( 'prolex_office_brand',    'EPBD · Themes Plugin' );
	$line1    = get_theme_mod( 'prolex_office_line1',    'হাজী মার্কেট, কলেজ রোড' );
	$line2    = get_theme_mod( 'prolex_office_line2',    'নালিতাবাড়ী পৌরসভা — ২১১০' );
	$district = get_theme_mod( 'prolex_office_district', 'শেরপুর, ময়মনসিংহ' );
	$country  = get_theme_mod( 'prolex_office_country',  'বাংলাদেশ' );
	$mapurl   = get_theme_mod( 'prolex_office_mapurl',   'https://maps.google.com/?q=Nalitabari+Sherpur+Bangladesh' );

	$payload = array(
		'brand'    => $brand,
		'line1'    => $line1,
		'line2'    => $line2,
		'district' => $district,
		'country'  => $country,
		'mapurl'   => $mapurl,
		'label'    => __( 'অফিসের ঠিকানা', 'prolex' ),
		'dir'      => __( 'গুগল ম্যাপে দেখুন', 'prolex' ),
	);
	?>
	<style id="epbd-office-css">
		.epbd-bento__tile--contact .epbd-bento__contact-addr{display:none!important}
		.epbd-office{display:flex;flex-direction:column;gap:6px;margin:10px 0 12px;padding:12px 14px;border-radius:12px;background:linear-gradient(180deg,#fff,#f8fafc);border:1px solid rgba(15,23,42,.08);box-shadow:0 1px 2px rgba(15,23,42,.04);font-size:.92rem;line-height:1.55;color:#0f172a}
		.epbd-office__label{display:inline-flex;align-items:center;gap:6px;font-size:.72rem;letter-spacing:.06em;text-transform:uppercase;font-weight:700;color:#475569}
		.epbd-office__label::before{content:"📍";font-size:.85rem}
		.epbd-office__brand{font-weight:700;color:#0f172a}
		.epbd-office__line{color:#334155}
		.epbd-office__country{color:#64748b;font-size:.85rem}
		.epbd-office__map{display:inline-flex;align-items:center;gap:6px;margin-top:4px;font-size:.82rem;font-weight:600;color:#2563eb;text-decoration:none}
		.epbd-office__map:hover{text-decoration:underline}
		/* Fix dark/invisible WA button text */
		.epbd-bento__tile--contact .epbd-bento__contact-wa{color:#fff!important;background:#16a34a!important;display:inline-flex!important;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;font-weight:600;text-decoration:none;box-shadow:0 2px 8px rgba(22,163,74,.25)}
		.epbd-bento__tile--contact .epbd-bento__contact-wa:hover{background:#15803d!important;color:#fff!important}
		.epbd-bento__tile--contact .epbd-bento__contact-wa svg{color:#fff}
	</style>
	<script id="epbd-office-js">
	(function(){
		var d = <?php echo wp_json_encode( $payload ); ?>;
		function esc(s){return String(s).replace(/[&<>"']/g,function(c){return({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"})[c]});}
		function render(){
			var tile = document.querySelector('.epbd-bento__tile--contact');
			if(!tile || tile.querySelector('.epbd-office')) return;
			var hours = tile.querySelector('.epbd-bento__contact-hours');
			var html = ''+
				'<div class="epbd-office" itemscope itemtype="https://schema.org/PostalAddress">'+
					'<span class="epbd-office__label">'+esc(d.label)+'</span>'+
					'<span class="epbd-office__brand">'+esc(d.brand)+'</span>'+
					'<span class="epbd-office__line" itemprop="streetAddress">'+esc(d.line1)+'</span>'+
					'<span class="epbd-office__line"><span itemprop="addressLocality">'+esc(d.line2)+'</span></span>'+
					'<span class="epbd-office__line"><span itemprop="addressRegion">'+esc(d.district)+'</span></span>'+
					'<span class="epbd-office__country" itemprop="addressCountry">'+esc(d.country)+'</span>'+
					(d.mapurl?'<a class="epbd-office__map" href="'+esc(d.mapurl)+'" target="_blank" rel="noopener">🗺️ '+esc(d.dir)+' →</a>':'')+
				'</div>';
			var wrap = document.createElement('div');
			wrap.innerHTML = html;
			var node = wrap.firstChild;
			if(hours && hours.parentNode){ hours.parentNode.insertBefore(node, hours); }
			else { tile.appendChild(node); }
		}
		if(document.readyState!=='loading'){render();}
		else{document.addEventListener('DOMContentLoaded',render);}
	})();
	</script>
	<?php
}, 95 );
