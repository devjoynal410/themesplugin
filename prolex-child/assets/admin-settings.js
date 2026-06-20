(function ($) {
    'use strict';
    $(function () {
        // Color pickers
        $('.prolex-color').wpColorPicker();

        // Media uploader (logo / favicon)
        $('.prolex-media-field').each(function () {
            var $field   = $(this);
            var $preview = $field.find('.prolex-media-preview');
            var $input   = $field.find('input[type=hidden]');
            var $upload  = $field.find('.prolex-media-upload');
            var $remove  = $field.find('.prolex-media-remove');
            var frame;

            $upload.on('click', function (e) {
                e.preventDefault();
                if (frame) { frame.open(); return; }
                frame = wp.media({
                    title: 'Select Image',
                    button: { text: 'Use this image' },
                    multiple: false
                });
                frame.on('select', function () {
                    var att = frame.state().get('selection').first().toJSON();
                    $input.val(att.id);
                    $preview.html('<img src="' + att.url + '" alt="" />');
                    $remove.show();
                });
                frame.open();
            });

            $remove.on('click', function (e) {
                e.preventDefault();
                $input.val('');
                $preview.empty();
                $remove.hide();
                // Mirror logo changes in the dedicated live preview.
                if ($field.data('target') === 'logo') {
                    var $lp = $('#prolex-brand-preview-logo');
                    if ($lp.length) {
                        var siteName = $lp.data('sitename') || $lp.find('.prolex-brand-preview-mock__name').text() || 'Site';
                        $lp.html('<span class="prolex-brand-preview-mock__name">' + siteName + '</span>');
                    }
                    var $thumb = $('#prolex-brand-logo-thumb');
                    if ($thumb.length) {
                        $thumb.html('<span class="prolex-brand-card__placeholder">No logo selected</span>');
                    }
                }
            });

            // Hook into the upload flow to also update the live preview.
            $upload.on('click', function () {
                // Defer attaching until frame is created in click handler above;
                // use setTimeout to bind after wp.media's select handler runs.
                setTimeout(function () {
                    if (!frame) return;
                    frame.off('select.prolexLive').on('select.prolexLive', function () {
                        var att = frame.state().get('selection').first().toJSON();
                        if ($field.data('target') === 'logo') {
                            var $lp = $('#prolex-brand-preview-logo');
                            if ($lp.length) $lp.html('<img src="' + att.url + '" alt="">');
                            var $thumb = $('#prolex-brand-logo-thumb');
                            if ($thumb.length) $thumb.html('<img src="' + att.url + '" alt="">');
                        }
                    });
                }, 50);
            });
        });

        /* Live tagline preview + character counter */
        var $tagline = $('input[data-prolex-live="tagline"]');
        if ($tagline.length) {
            var $out   = $('#prolex-brand-preview-tagline');
            var $count = $('#prolex-tagline-count');
            var max    = parseInt($tagline.attr('maxlength'), 10) || 120;
            function syncTagline() {
                var v = $tagline.val();
                $out.text(v);
                $count.text(v.length);
                $count.parent().toggleClass('is-over', v.length > max - 10);
            }
            $tagline.on('input change', syncTagline);
            syncTagline();
        }
    });
})(jQuery);

/* v1.2.4 — Live ON/OFF status pill update for accessible header toggles */
(function ($) {
    $(function () {
        $('.prolex-opt-toggle input[type="checkbox"]').on('change', function () {
            var $pill = $(this).closest('.prolex-opt-toggle').find('.prolex-opt-status');
            $pill.text(this.checked ? ($pill.data('on-text') || 'ON') : ($pill.data('off-text') || 'OFF'));
        });
    });
})(jQuery);
