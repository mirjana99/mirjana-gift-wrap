define([
    'Magento_Checkout/js/view/summary/abstract-total',
    'Magento_Checkout/js/model/totals'
], function (Component, totals) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Mirjana_GiftWrap/summary/gift-wrap'
        },

        /**
         * @return {Boolean}
         */
        isDisplayed: function () {
            return this.isFullMode() && this.getPureValue() > 0;
        },

        /**
         * @return {String}
         */
        getTitle: function () {
            var segment = totals.getSegment('gift_wrap');

            return segment ? segment.title : this.title;
        },

        /**
         * @return {Number}
         */
        getPureValue: function () {
            var segment = totals.getSegment('gift_wrap');

            return segment ? parseFloat(segment.value) : 0;
        },

        /**
         * @return {String}
         */
        getValue: function () {
            return this.getFormattedPrice(this.getPureValue());
        }
    });
});
