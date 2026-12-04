define([
    'Mirjana_GiftWrap/js/view/summary/gift-wrap'
], function (Component) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Mirjana_GiftWrap/cart/totals/gift-wrap'
        },

        /**
         * The cart page has no checkout steps, so show the row whenever there is a fee.
         *
         * @return {Boolean}
         */
        isDisplayed: function () {
            return this.getPureValue() > 0;
        }
    });
});
