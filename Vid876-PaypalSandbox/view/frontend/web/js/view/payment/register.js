define([
    'uiComponent',
    'Magento_Checkout/js/model/payment/renderer-list'
], function (Component, rendererList) {
    'use strict';

    rendererList.push({
        type: 'vid876_paypal',
        component: 'Vid876_PaypalSandbox/js/view/payment/method'
    });

    return Component.extend({});
});
