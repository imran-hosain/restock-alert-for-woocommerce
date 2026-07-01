/**
 * Restock Alert for WooCommerce — frontend JS.
 */
(function ($) {
    'use strict';

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    }

    function setMessage($form, text, type) {
        var $message = $form.find('.rafw-notify-message');
        $message.text(text);
        $message.removeClass('is-success is-error');
        if (type) {
            $message.addClass(type);
        }
    }

    $(document).on('click', '.rafw-notify-submit', function () {
        var $button = $(this);
        var $form = $button.closest('.rafw-notify-form');
        var $emailInput = $form.find('.rafw-notify-email');
        var email = $.trim($emailInput.val());
        var productId = $form.data('product-id');

        if (!isValidEmail(email)) {
            setMessage($form, rafwData.i18n.invalidEmail, 'is-error');
            $emailInput.trigger('focus');
            return;
        }

        $button.prop('disabled', true);
        setMessage($form, '', '');

        $.ajax({
            url: rafwData.ajaxUrl,
            method: 'POST',
            data: {
                action: 'rafw_subscribe',
                nonce: rafwData.nonce,
                product_id: productId,
                email: email
            }
        })
            .done(function (response) {
                if (response && response.success) {
                    setMessage($form, response.data.message, 'is-success');
                    $emailInput.val('').prop('disabled', true);
                    $button.prop('disabled', true);
                } else {
                    var message = (response && response.data && response.data.message) ? response.data.message : rafwData.i18n.genericError;
                    setMessage($form, message, 'is-error');
                    $button.prop('disabled', false);
                }
            })
            .fail(function () {
                setMessage($form, rafwData.i18n.genericError, 'is-error');
                $button.prop('disabled', false);
            });
    });
})(jQuery);