/* Prolex admin Products editor — validation + tiers repeater + live preview refresh */
(function($){
	$(function(){
		/* ---------- Validation ---------- */
		var rules = {
			prolex_benefits: { sep:'|',  min:2, label:'Benefits',  format:'icon | title' },
			prolex_steps:    { sep:'|',  min:2, label:'Steps',     format:'icon | title | description' },
			prolex_faqs:     { sep:'||', min:2, label:'FAQ',       format:'প্রশ্ন || উত্তর' },
			prolex_reviews:  { sep:'|',  min:3, label:'Reviews',   format:'নাম | পদ | রিভিউ' },
			prolex_tiers:    { sep:'|',  min:3, label:'Tiers',     format:'sites | price | label | popular(y/n)' }
		};
		Object.keys(rules).forEach(function(name){
			var $ta = $('textarea[name="'+name+'"]');
			if(!$ta.length) return;
			var $warn = $('<div class="prolex-warn"></div>').insertAfter($ta);
			function validate(){
				var r = rules[name];
				var lines = $ta.val().split('\n');
				var errs = [];
				lines.forEach(function(ln, i){
					var s = ln.trim();
					if(!s) return;
					var parts = s.split(r.sep);
					if(parts.length < r.min){
						errs.push('Line ' + (i+1) + ': expected "' + r.format + '"');
					}
				});
				if(errs.length){
					$ta.addClass('prolex-invalid');
					$warn.addClass('show').html('⚠ <strong>'+r.label+'</strong> format issues:<ul><li>'+errs.join('</li><li>')+'</li></ul>');
				} else {
					$ta.removeClass('prolex-invalid');
					$warn.removeClass('show').empty();
				}
			}
			$ta.on('input blur', validate);
			validate();
		});

		/* ---------- Buy URL validation ---------- */
		var $buy = $('input[name="prolex_buy_url"]');
		if ($buy.length) {
			var $bwarn = $('<div class="prolex-warn" style="margin-top:6px"></div>').insertAfter($buy);
			function validBuyUrl(v){
				v = String(v||'').trim();
				if (v === '') return { ok:true };
				// Allow: absolute http(s), root-relative /path, #anchor, mailto:, tel:, wa.me link.
				if (/^https?:\/\/[^\s]+\.[^\s]+/i.test(v)) return { ok:true };
				if (/^\/[^\s]*$/.test(v)) return { ok:true };
				if (/^#[A-Za-z0-9_-]+$/.test(v)) return { ok:true };
				if (/^(mailto:|tel:)[^\s]+/i.test(v)) return { ok:true };
				if (/\s/.test(v)) return { ok:false, msg:'URL-এ স্পেস থাকা যাবে না।' };
				if (/^www\./i.test(v)) return { ok:false, msg:'লিংকের শুরুতে https:// দিন (যেমন https://example.com)।' };
				return { ok:false, msg:'অবৈধ লিংক — https://example.com বা /pricing/ বা #anchor ফরম্যাটে দিন।' };
			}
			function check(){
				var r = validBuyUrl($buy.val());
				if (r.ok) {
					$buy.removeClass('prolex-invalid');
					$bwarn.removeClass('show').empty();
				} else {
					$buy.addClass('prolex-invalid');
					$bwarn.addClass('show').html('⚠ <strong>Buy URL:</strong> ' + r.msg);
				}
			}
			$buy.on('input blur', check);
			check();
		}

		/* ---------- Tiers Repeater ---------- */
		var $tiers = $('textarea[name="prolex_tiers"]');
		if($tiers.length){
			$tiers.hide();
			var $rep = $('<div class="prolex-tiers-rep"></div>').insertAfter($tiers);
			$rep.append('<div class="prolex-tiers-rep__hint">sites · price · label · 👑 popular</div>');
			var $list = $('<div class="prolex-tiers-rep__list"></div>').appendTo($rep);
			var $add = $('<button type="button" class="button button-secondary prolex-tiers-rep__add">+ Add tier</button>').appendTo($rep);
			var $show = $('<button type="button" class="button-link" style="margin-left:8px">View raw</button>').appendTo($rep);
			$show.on('click', function(e){ e.preventDefault(); $tiers.toggle(); });

			function row(t){
				var $r = $(
					'<div class="prolex-tiers-rep__row">'+
					'<input type="text" data-k="sites"  placeholder="1">'+
					'<input type="text" data-k="price"  placeholder="500">'+
					'<input type="text" data-k="label"  placeholder="১ সাইট">'+
					'<label class="pop" title="Most popular"><input type="checkbox" data-k="popular"> 👑</label>'+
					'<div class="ops">'+
					  '<button type="button" class="button" data-op="up" title="Up">▲</button>'+
					  '<button type="button" class="button" data-op="down" title="Down">▼</button>'+
					  '<button type="button" class="button button-link-delete" data-op="rm" title="Remove">×</button>'+
					'</div>'+
					'</div>'
				);
				$r.find('[data-k=sites]').val(t.sites);
				$r.find('[data-k=price]').val(t.price);
				$r.find('[data-k=label]').val(t.label);
				$r.find('[data-k=popular]').prop('checked', !!t.popular);
				return $r;
			}
			function parse(raw){
				return raw.split('\n').map(function(l){ return l.trim(); }).filter(Boolean).map(function(l){
					var p = l.split('|').map(function(x){ return x.trim(); });
					if(p.length < 3) return null;
					return { sites:p[0]||'', price:p[1]||'', label:p[2]||'', popular:(p[3]||'').toLowerCase()==='y' };
				}).filter(Boolean);
			}
			function serialize(){
				var lines = [];
				$list.children().each(function(){
					var $r = $(this);
					var s = $r.find('[data-k=sites]').val().trim();
					var p = $r.find('[data-k=price]').val().trim();
					var l = $r.find('[data-k=label]').val().trim();
					var pop = $r.find('[data-k=popular]').is(':checked') ? 'y' : 'n';
					if(!s && !p && !l) return;
					lines.push([s,p,l,pop].join(' | '));
				});
				$tiers.val(lines.join('\n')).trigger('input');
			}
			parse($tiers.val()).forEach(function(t){ $list.append(row(t)); });
			if(!$list.children().length){ $list.append(row({sites:'',price:'',label:'',popular:false})); }
			$add.on('click', function(){ $list.append(row({sites:'',price:'',label:'',popular:false})); serialize(); });
			$list.on('input change', 'input', serialize);
			$list.on('click', '[data-op]', function(){
				var $r = $(this).closest('.prolex-tiers-rep__row');
				var op = $(this).data('op');
				if(op==='rm') $r.remove();
				else if(op==='up' && $r.prev().length) $r.insertBefore($r.prev());
				else if(op==='down' && $r.next().length) $r.insertAfter($r.next());
				serialize();
			});
			// Final serialize on submit safety
			$('form#post').on('submit', serialize);
		}

		/* ---------- Live Preview refresh ---------- */
		var $frame = $('#prolex-lp-frame');
		if($frame.length){
			var lpBaseSrc = ($frame.attr('src') || '').split('?')[0];
			var lpStatus  = $('<span style="margin-left:8px;font-size:12px;color:#666"></span>').appendTo('.prolex-lp-toolbar');
			function refresh(){
				$frame.attr('src', lpBaseSrc + '?_t=' + Date.now() + '&preview=true');
				lpStatus.text('✓ Updated ' + new Date().toLocaleTimeString());
			}
			$('#prolex-lp-refresh').on('click', refresh);
			// After any WP autosave or heartbeat tick, refresh
			$(document).on('heartbeat-tick', function(){
				if($('#prolex-lp-auto').is(':checked')) setTimeout(refresh, 600);
			});
			$(document).on('after-autosave', function(){
				if($('#prolex-lp-auto').is(':checked')) setTimeout(refresh, 400);
			});
			// Classic editor: after click of #publish, refresh after delay
			$('#publish, #save-post').on('click', function(){
				if($('#prolex-lp-auto').is(':checked')) setTimeout(refresh, 2500);
			});

			/* ---------- Realtime: debounced ACF + meta-box change → trigger WP autosave ---------- */
			var debTimer = null;
			function scheduleAutosave(){
				if(!$('#prolex-lp-auto').is(':checked')) return;
				lpStatus.text('… typing');
				clearTimeout(debTimer);
				debTimer = setTimeout(function(){
					lpStatus.text('… saving draft');
					try {
						if (window.wp && wp.autosave && wp.autosave.server && wp.autosave.server.triggerSave) {
							wp.autosave.server.triggerSave();
						} else if (window.autosave) {
							window.autosave();
						}
					} catch(e){ lpStatus.text('autosave err: ' + e.message); }
				}, 1500);
			}
			// Watch ACF field changes + Prolex meta box inputs.
			$(document).on('input change',
				'.acf-field input, .acf-field textarea, .acf-field select, ' +
				'#prolex_product_meta input, #prolex_product_meta textarea, #prolex_product_meta select, ' +
				'#titlediv input, #postexcerpt textarea',
				scheduleAutosave
			);
			// ACF repeater row add/remove events
			if (window.acf && acf.addAction) {
				acf.addAction('append', scheduleAutosave);
				acf.addAction('remove', scheduleAutosave);
				acf.addAction('sortstop', scheduleAutosave);
			}
			// TinyMCE content changes (WP editor)
			$(document).on('tinymce-editor-init', function(e, editor){
				editor.on('change keyup', scheduleAutosave);
			});

			/* ---------- Share Preview link ---------- */
			var $shareBtn = $('#prolex-lp-share');
			var $shareBox = $('#prolex-lp-share-box');
			var $shareUrl = $('#prolex-lp-share-url');
			var $shareMeta= $('#prolex-lp-share-meta');
			function shareReq(op){
				return $.post(ajaxurl, {
					action: 'prolex_share_preview',
					op: op,
					post_id: $shareBtn.data('post'),
					_wpnonce: $shareBtn.data('nonce')
				});
			}
			$shareBtn.on('click', function(){
				$shareBtn.prop('disabled', true).text('… generating');
				shareReq('create').done(function(r){
					if(r && r.success){
						$shareUrl.val(r.data.url);
						$shareMeta.text('Anyone with this link can view this preview — expires in ' + r.data.expires_in + '.');
						$shareBox.show();
						$shareUrl.trigger('focus').trigger('select');
					} else {
						alert('Failed: ' + ((r && r.data && r.data.msg) || 'unknown'));
					}
				}).fail(function(x){
					alert('Network error: ' + x.status);
				}).always(function(){
					$shareBtn.prop('disabled', false).text('🔗 Share Preview');
				});
			});
			$('#prolex-lp-share-copy').on('click', function(){
				$shareUrl.trigger('select');
				try {
					if(navigator.clipboard){ navigator.clipboard.writeText($shareUrl.val()); }
					else { document.execCommand('copy'); }
					var t=$(this); var orig=t.text(); t.text('✓ Copied');
					setTimeout(function(){ t.text(orig); }, 1500);
				} catch(e){ alert('Copy failed: '+e.message); }
			});
			$('#prolex-lp-share-revoke').on('click', function(){
				if(!confirm('Disable this share link?')) return;
				shareReq('revoke').done(function(){
					$shareBox.hide(); $shareUrl.val('');
				});
			});
		}
	});
})(jQuery);