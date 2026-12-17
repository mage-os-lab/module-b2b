/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */

/**
 * A grouped, tree-style picker for capability tokens, in the spirit of
 * Magento's ACL resource tree. It extends the multiselect element, so the
 * stored value, validation and submit behaviour are unchanged — only the
 * presentation becomes a collapsible group/checkbox tree. The model is the
 * single source of truth: a click toggles it and the reactive `checked`
 * binding repaints the box, so native toggling is suppressed.
 */
define([
    'underscore',
    'ko',
    'Magento_Ui/js/form/element/multiselect'
], function (_, ko, Multiselect) {
    'use strict';

    if (!ko.bindingHandlers.indeterminate) {
        ko.bindingHandlers.indeterminate = {
            update: function (element, valueAccessor) {
                element.indeterminate = !!ko.unwrap(valueAccessor());
            }
        };
    }

    return Multiselect.extend({
        defaults: {
            elementTmpl: 'MageOS_B2BCompanyRoles/form/element/capability-tree'
        },

        /**
         * A grouped option carries its tokens nested under `value`.
         *
         * @param {Object} option
         * @return {Boolean}
         */
        isGroup: function (option) {
            return _.isArray(option.value);
        },

        /**
         * @param {Object} group
         * @return {Array} the tokens declared under a group node
         */
        groupTokens: function (group) {
            return _.pluck(group.value, 'value');
        },

        /**
         * Reads the observable value so bindings re-evaluate on every change.
         *
         * @param {String} token
         * @return {Boolean}
         */
        isSelected: function (token) {
            return _.contains(this.value() || [], token);
        },

        /**
         * @param {String} token
         */
        toggle: function (token) {
            var selected = (this.value() || []).slice();

            this.value(
                _.contains(selected, token)
                    ? _.without(selected, token)
                    : selected.concat(token)
            );
        },

        /**
         * @param {Object} group
         * @return {Boolean} every token in the group is granted
         */
        isGroupSelected: function (group) {
            var tokens = this.groupTokens(group);

            return tokens.length > 0 && _.every(tokens, this.isSelected, this);
        },

        /**
         * @param {Object} group
         * @return {Boolean} some but not all tokens in the group are granted
         */
        isGroupPartial: function (group) {
            var tokens = this.groupTokens(group),
                granted = _.filter(tokens, this.isSelected, this).length;

            return granted > 0 && granted < tokens.length;
        },

        /**
         * Grants the whole group, or clears it when already fully granted.
         *
         * @param {Object} group
         */
        toggleGroup: function (group) {
            var tokens = this.groupTokens(group),
                selected = (this.value() || []).slice();

            this.value(
                this.isGroupSelected(group)
                    ? _.difference(selected, tokens)
                    : _.union(selected, tokens)
            );
        }
    });
});
