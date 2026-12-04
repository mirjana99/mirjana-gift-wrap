define([
    'ko',
    'uiComponent',
    'Magento_Checkout/js/model/quote',
    'Magento_Customer/js/model/customer',
    'Magento_Checkout/js/model/url-builder',
    'mage/storage',
    'Magento_Checkout/js/model/error-processor',
    'Magento_Checkout/js/model/full-screen-loader',
    'Magento_Checkout/js/action/get-totals',
    'Magento_Catalog/js/price-utils'
], function (
    ko,
    Component,
    quote,
    customer,
    urlBuilder,
    storage,
    errorProcessor,
    fullScreenLoader,
    getTotalsAction,
    priceUtils
) {
    'use strict';

    var config = window.checkoutConfig.giftWrap || {};

    return Component.extend({
        defaults: {
            template: 'Mirjana_GiftWrap/checkout/gift-wrap'
        },

        isAvailable: !!config.available,
        reverting: false,

        /** @inheritdoc */
        initialize: function () {
            this._super();
            this.selected = ko.observable(!!config.selected);
            this.selected.subscribe(this.save, this);

            return this;
        },

        /**
         * @return {String}
         */
        getPrice: function () {
            return priceUtils.formatPriceLocale(config.price, quote.getPriceFormat());
        },

        /**
         * Saves the choice on the cart, then reloads the totals.
         *
         * @param {Boolean} enabled
         */
        save: function (enabled) {
            var self = this,
                url;

            if (this.reverting) {
                return;
            }

            url = customer.isLoggedIn() ?
                urlBuilder.createUrl('/carts/mine/gift-wrap', {}) :
                urlBuilder.createUrl('/guest-carts/:cartId/gift-wrap', {
                    cartId: quote.getQuoteId()
                });

            fullScreenLoader.startLoader();
            storage.put(url, JSON.stringify({
                enabled: enabled
            })).done(function () {
                getTotalsAction([]);
            }).fail(function (response) {
                errorProcessor.process(response);
                // Put the checkbox back without sending another request.
                self.reverting = true;
                self.selected(!enabled);
                self.reverting = false;
            }).always(function () {
                fullScreenLoader.stopLoader();
            });
        }
    });
});
