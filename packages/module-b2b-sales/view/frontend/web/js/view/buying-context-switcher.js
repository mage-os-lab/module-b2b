/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */
define([
    'jquery',
    'uiComponent',
    'Magento_Customer/js/customer-data',
    'mage/cookies'
], function ($, Component, customerData) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'MageOS_B2BSales/buying-context-switcher'
        },

        /**
         * @returns {Object}
         */
        initialize: function () {
            this._super();
            this.context = customerData.get('b2b-buying-context');
            this.formKey = $.mage.cookies.get('form_key');

            return this;
        },

        /**
         * Submit the enclosing form (full page POST to the apply controller)
         * when the customer picks a different option.
         *
         * requestSubmit() is used rather than submit() so the native "submit"
         * event fires: customer-data listens for it to invalidate the cart and
         * buying-context sections, so the mini-cart and this switcher reflect the
         * new context after the reload. submit() skips that event and leaves them
         * stale. A guarded fallback keeps older browsers working.
         *
         * @param {Object} data
         * @param {Event} event
         * @returns {Boolean}
         */
        onChange: function (data, event) {
            var form = event.target.form;

            if (!form) {
                return true;
            }

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else if (form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))) {
                form.submit();
            }

            return true;
        }
    });
});
