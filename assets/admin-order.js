/* Order screen: apply a campaign to one line or to the whole order. */
jQuery(function ($) {
    'use strict';
    $(document).on('click', '.g2rd-promo-order button', function () {
        var button = $(this), box = button.closest('.g2rd-promo-order'), campaign = box.find('select').val();
        if (campaign === '') { window.alert(window.G2RDPromoOrder.choose); return; }
        var wc = window.woocommerce_admin_meta_boxes;
        // Same address source as WooCommerce's own "Recalculate" button.
        var prefix = wc.tax_based_on === 'shipping' && $('#_shipping_country').val() ? '#_shipping_' : '#_billing_';
        var data = {
            action: 'g2rd_promo_order', nonce: window.G2RDPromoOrder.nonce, campaign: campaign,
            item_id: box.data('item'), order_id: wc.post_id,
            country: $(prefix + 'country').val(), state: $(prefix + 'state').val(),
            postcode: $(prefix + 'postcode').val(), city: $(prefix + 'city').val()
        };
        if ($('#customer_user').length) { data.customer = $('#customer_user').val() || 0; }
        button.prop('disabled', true);
        $.post(window.ajaxurl, data)
            .done(function (response) {
                window.alert(response.data.message);
                $('#woocommerce-order-items').trigger('wc_order_items_reload');
            })
            .fail(function (xhr) {
                var json = xhr.responseJSON;
                window.alert(json && json.data ? json.data.message : window.G2RDPromoOrder.error);
            })
            .always(function () { button.prop('disabled', false); });
    });
});
