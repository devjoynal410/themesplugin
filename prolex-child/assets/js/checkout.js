/**
 * Themes Plugin Checkout — localStorage cart → AJAX submit → success redirect
 * Depends on: window.EPBD_CHECKOUT = { ajax_url, nonce, success_url, cart_url, i18n }
 */
(function ($) {
    'use strict';

    var CFG = window.EPBD_CHECKOUT || {};
    var CART_KEY = 'epbd_cart';
    var T = CFG.i18n || {};

    function t(key, fallback) {
        return (T && T[key]) ? T[key] : fallback;
    }

    function getCart() {
        try {
            var raw = localStorage.getItem(CART_KEY);
            var data = raw ? JSON.parse(raw) : [];
            return Array.isArray(data) ? data : [];
        } catch (e) {
            return [];
        }
    }

    function clearCart() {
        try { localStorage.removeItem(CART_KEY); } catch (e) {}
    }

    function money(n) {
        n = Number(n) || 0;
        return '৳ ' + n.toLocaleString('en-IN', { maximumFractionDigits: 0 });
    }

    function calcTotal(cart) {
        return cart.reduce(function (sum, it) {
            var price = Number(it.price) || 0;
            var qty = Number(it.qty) || 1;
            return sum + (price * qty);
        }, 0);
    }

    function renderSummary(cart) {
        var $wrap = $('#epbd-checkout-summary');
        if (!$wrap.length) return;
        if (!cart.length) {
            $wrap.html('<p class="epbd-empty">' + t('empty_cart', 'আপনার কার্ট খালি।') + '</p>');
            return;
        }
        var rows = cart.map(function (it) {
            var name = $('<div/>').text(it.name || it.title || '').html();
            var tier = it.tier ? '<small> · ' + $('<div/>').text(it.tier).html() + '</small>' : '';
            var qty = Number(it.qty) || 1;
            var price = Number(it.price) || 0;
            return '<tr>' +
                '<td>' + name + tier + '</td>' +
                '<td class="qty">×' + qty + '</td>' +
                '<td class="price">' + money(price * qty) + '</td>' +
                '</tr>';
        }).join('');
        var total = calcTotal(cart);
        $wrap.html(
            '<table class="epbd-summary-table"><tbody>' + rows + '</tbody>' +
            '<tfoot><tr><th colspan="2">' + t('total', 'মোট') + '</th>' +
            '<th class="price">' + money(total) + '</th></tr></tfoot></table>'
        );
        $('#epbd-cart-total-input').val(total);
    }

    function showError(msg) {
        var $err = $('#epbd-checkout-error');
        if (!$err.length) {
            $err = $('<div id="epbd-checkout-error" class="epbd-alert epbd-alert--error" role="alert"></div>')
                .prependTo('#epbd-checkout-form');
        }
        $err.text(msg).show();
        $('html, body').animate({ scrollTop: $err.offset().top - 80 }, 250);
    }

    function clearError() {
        $('#epbd-checkout-error').hide().empty();
        $('.epbd-field-error').remove();
        $('.epbd-field--invalid').removeClass('epbd-field--invalid');
    }

    function fieldError($field, msg) {
        $field.addClass('epbd-field--invalid');
        $('<span class="epbd-field-error"></span>').text(msg).insertAfter($field);
    }

    function validate($form) {
        clearError();
        var ok = true;
        var required = $form.find('[data-required="1"]:visible, [required]:visible');
        required.each(function () {
            var $f = $(this);
            if (!String($f.val() || '').trim()) {
                fieldError($f, t('field_required', 'এই ঘরটি পূরণ করুন।'));
                ok = false;
            }
        });

        var email = String($form.find('[name="client_email"]').val() || '').trim();
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            fieldError($form.find('[name="client_email"]'), t('invalid_email', 'সঠিক ইমেইল দিন।'));
            ok = false;
        }

        var wa = String($form.find('[name="client_whatsapp"]').val() || '').trim();
        if (wa && !/^[0-9+\-\s]{7,20}$/.test(wa)) {
            fieldError($form.find('[name="client_whatsapp"]'), t('invalid_phone', 'সঠিক WhatsApp নম্বর দিন।'));
            ok = false;
        }

        var trx = String($form.find('[name="trx_id"]').val() || '').trim();
        if (!trx || trx.length < 6) {
            fieldError($form.find('[name="trx_id"]'), t('invalid_trx', 'সঠিক TrxID দিন (৬+ অক্ষর)।'));
            ok = false;
        }

        var access = $form.find('[name="access_type"]:checked').val();
        if (access === 'creds') {
            ['site_username', 'site_password'].forEach(function (n) {
                var $f = $form.find('[name="' + n + '"]');
                if (!String($f.val() || '').trim()) {
                    fieldError($f, t('field_required', 'এই ঘরটি পূরণ করুন।'));
                    ok = false;
                }
            });
        } else if (access === 'temp_url') {
            var $u = $form.find('[name="temp_login_url"]');
            var url = String($u.val() || '').trim();
            if (!/^https?:\/\/.+/i.test(url)) {
                fieldError($u, t('invalid_url', 'সঠিক URL দিন (https://...)।'));
                ok = false;
            }
        }

        if (!ok) {
            showError(t('fix_errors', 'অনুগ্রহ করে চিহ্নিত ঘরগুলো ঠিক করুন।'));
        }
        return ok;
    }

    function bindAccessToggle() {
        var $form = $('#epbd-checkout-form');
        $form.on('change', '[name="access_type"]', function () {
            var val = $(this).val();
            $form.find('.epbd-access-creds').toggle(val === 'creds');
            $form.find('.epbd-access-temp').toggle(val === 'temp_url');
        });
        $form.find('[name="access_type"]:checked').trigger('change');
    }

    function bindSubmit() {
        $('#epbd-checkout-form').on('submit', function (e) {
            e.preventDefault();
            var $form = $(this);
            var cart = getCart();

            if (!cart.length) {
                showError(t('empty_cart', 'আপনার কার্ট খালি।'));
                if (CFG.cart_url) setTimeout(function () { window.location.href = CFG.cart_url; }, 1200);
                return;
            }
            if (!validate($form)) return;

            var $btn = $form.find('[type="submit"]');
            var oldText = $btn.text();
            $btn.prop('disabled', true).text(t('submitting', 'সাবমিট হচ্ছে...'));

            var payload = {
                action: 'epbd_submit_order',
                nonce: CFG.nonce || '',
                cart: JSON.stringify(cart),
                cart_total: calcTotal(cart),
                client_name: $form.find('[name="client_name"]').val(),
                client_email: $form.find('[name="client_email"]').val(),
                client_whatsapp: $form.find('[name="client_whatsapp"]').val(),
                website_url: $form.find('[name="website_url"]').val(),
                access_type: $form.find('[name="access_type"]:checked').val(),
                site_username: $form.find('[name="site_username"]').val(),
                site_password: $form.find('[name="site_password"]').val(),
                temp_login_url: $form.find('[name="temp_login_url"]').val(),
                payment_method: $form.find('[name="payment_method"]:checked').val(),
                trx_id: $form.find('[name="trx_id"]').val(),
                sender_number: $form.find('[name="sender_number"]').val(),
                notes: $form.find('[name="notes"]').val()
            };

            $.ajax({
                url: CFG.ajax_url,
                method: 'POST',
                dataType: 'json',
                data: payload,
                timeout: 30000
            }).done(function (res) {
                if (res && res.success && res.data && res.data.order_id) {
                    clearCart();
                    var url = res.data.redirect_url || CFG.success_url;
                    var sep = url.indexOf('?') > -1 ? '&' : '?';
                    window.location.href = url + sep + 'order=' + encodeURIComponent(res.data.order_id);
                } else {
                    var msg = (res && res.data && res.data.message) ? res.data.message :
                        t('submit_failed', 'অর্ডার সাবমিট ব্যর্থ হয়েছে। আবার চেষ্টা করুন।');
                    showError(msg);
                    $btn.prop('disabled', false).text(oldText);
                }
            }).fail(function (xhr) {
                var msg = t('network_error', 'নেটওয়ার্ক সমস্যা। আবার চেষ্টা করুন।');
                if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
                    msg = xhr.responseJSON.data.message;
                }
                showError(msg);
                $btn.prop('disabled', false).text(oldText);
            });
        });
    }

    function guardEmptyCart() {
        var cart = getCart();
        if (!cart.length && CFG.cart_url) {
            var $g = $('#epbd-checkout-guard');
            if ($g.length) {
                $g.show();
                $('#epbd-checkout-form').hide();
            }
        }
    }

    $(function () {
        if (!$('#epbd-checkout-form').length) return;
        var cart = getCart();
        renderSummary(cart);
        guardEmptyCart();
        bindAccessToggle();
        bindSubmit();
    });
})(jQuery);