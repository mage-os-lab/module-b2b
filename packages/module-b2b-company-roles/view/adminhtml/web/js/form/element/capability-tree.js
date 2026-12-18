/**
 * Copyright © Mage-OS. All rights reserved.
 * See LICENSE for license details.
 */

/**
 * A grouped, tree-style picker for capability tokens, in the spirit of
 * Magento's ACL resource tree. It extends the multiselect element, so the
 * stored value, validation and submit behaviour are unchanged — only the
 * presentation becomes a group/checkbox tree.
 *
 * Selection is driven by a dedicated `selected` observableArray so the leaf
 * checkboxes use Knockout's native array-membership binding (`checked` +
 * `checkedValue`) — the one pattern that reliably toggles in both directions.
 * It is kept in lock-step with the element `value` the multiselect submits.
 * Each group header is a writable computed that reads "all granted?" and
 * writes "grant/clear the whole group".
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
         * @inheritdoc
         */
        initObservable: function () {
            this._super();

            this.selected = ko.observableArray((this.value() || []).slice());

            // Two-way lock-step with the submitted `value`, guarded against the
            // echo so the two subscriptions do not loop.
            var syncing = false;

            this.selected.subscribe(function (tokens) {
                if (syncing) {
                    return;
                }
                syncing = true;
                this.value(tokens.slice());
                syncing = false;
            }, this);

            this.value.subscribe(function (tokens) {
                if (syncing) {
                    return;
                }
                syncing = true;
                this.selected((tokens || []).slice());
                syncing = false;
            }, this);

            return this;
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
         * @param {String} token
         * @return {Boolean}
         */
        isSelected: function (token) {
            return _.contains(this.selected(), token);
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
         * A per-group writable computed for the header checkbox: reads whether
         * the whole group is granted, writes to grant or clear it. Memoised on
         * the group node so a render does not recreate it.
         *
         * @param {Object} group
         * @return {Function} knockout writable computed
         */
        groupChecked: function (group) {
            var self = this;

            if (!group._checked) {
                group._checked = ko.computed({
                    read: function () {
                        return self.isGroupSelected(group);
                    },
                    write: function (checked) {
                        var tokens = self.groupTokens(group);

                        self.selected(
                            checked
                                ? _.union(self.selected(), tokens)
                                : _.difference(self.selected(), tokens)
                        );
                    }
                });
            }

            return group._checked;
        }
    });
});
