/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The sign-in page's section of other ways to sign in, moved under the sign-in button and shown.
 *
 * The template prints the section hidden among the sign-in form's additional fields, which come before the form's
 * actions toolbar (the sign-in button and the forgotten-password link). The widget moves the section to right after
 * that toolbar and only then shows it, so the page does not jump; from then on the section shows while one of its
 * actions (an element with the class `action`) shows, since an action may be printed hidden and shown by a script of
 * its own. A form without such a toolbar leaves the section hidden where it was printed. A root the widget was started
 * on before is left as it is.
 *
 * `x-magento-init` starts the widget on the section's root with the template's config.
 */
define([], function () {
    'use strict';

    /** The roots the widget was started on */
    const held = new WeakSet();

    /**
     * @param {unknown} config
     * @returns {import('Hryvinskyi_CustomerSignInFrontend/js/login-alternatives').SectionConfig}
     */
    function read(config) {
        const selector = typeof config === 'object' && config !== null && 'toolbarSelector' in config
            ? config.toolbarSelector
            : undefined;
        if (typeof selector !== 'string' || selector === '') {
            throw new TypeError('The section\'s config needs the text toolbarSelector');
        }

        return Object.freeze({ toolbarSelector: selector });
    }

    /**
     * Whether one of the section's actions shows: an element with the class `action` that is not hidden, nor inside a
     * hidden part of the section
     *
     * @param {Element} root
     * @returns {boolean}
     */
    function hasShownAction(root) {
        return Array.prototype.some.call(root.querySelectorAll('.action'), function (/** @type {Element} */ action) {
            const hidden = action.closest('[hidden]');

            return hidden === null || hidden === root;
        });
    }

    /**
     * @param {unknown} rawConfig
     * @param {Element} root
     * @returns {void}
     */
    function mount(rawConfig, root) {
        const config = read(rawConfig);
        if (held.has(root)) {
            return;
        }
        held.add(root);
        const form = root.closest('form');
        const toolbar = form === null ? null : form.querySelector(config.toolbarSelector);
        if (toolbar === null) {
            return;
        }
        toolbar.after(root);
        const showWhileAnActionShows = function () {
            const shown = hasShownAction(root);
            if (root.hasAttribute('hidden') === shown) {
                root.toggleAttribute('hidden', !shown);
            }
        };
        showWhileAnActionShows();
        const view = root.ownerDocument.defaultView;
        if (view === null) {
            return;
        }
        new view.MutationObserver(showWhileAnActionShows).observe(root, {
            subtree: true,
            attributes: true,
            attributeFilter: ['hidden']
        });
    }

    /**
     * @param {unknown} config
     * @param {HTMLElement} root
     * @returns {void}
     */
    function start(config, root) {
        mount(config, root);
    }

    /** @type {import('Hryvinskyi_CustomerSignInFrontend/js/login-alternatives').LoginAlternatives} */
    const widget = Object.assign(start, { mount: mount });

    return widget;
});
