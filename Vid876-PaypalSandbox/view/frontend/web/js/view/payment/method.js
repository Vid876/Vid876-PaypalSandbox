define([
    'Magento_Checkout/js/view/payment/default',
    'Magento_Checkout/js/model/full-screen-loader',
    'mage/url'
], function (Component, loader, url) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Vid876_PaypalSandbox/payment/method'
        },
        redirectAfterPlaceOrder: false,

        afterPlaceOrder: function () {
            loader.startLoader();
            window.location.assign(url.build('vid876paypal/payment/index'));
        }
    });
});
