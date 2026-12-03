/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */
// @ts-check

/*
 * The sign-in page's section of other ways to sign in: printed hidden among the form's additional fields, it is moved
 * to right after the form's actions toolbar (the sign-in button and the forgotten-password link) and shown there.
 */
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { Window } from 'happy-dom';
import { asDom, loadModule } from './load-module.mjs';

const CONFIG = Object.freeze({ toolbarSelector: '.actions-toolbar' });
const SECTION = '<div id="section" hidden><div class="or">or</div>'
    + '<button type="button" class="action secondary">Another way</button>'
    + '</div>';

/**
 * A sign-in form with a section printed among its additional fields
 *
 * @param {string} toolbar The form's actions toolbar, or nothing
 * @param {string} [section] The section's markup
 * @returns {Document}
 */
function signInForm(toolbar, section = SECTION) {
    const window = new Window({ url: 'https://shop.example/customer/account/login/' });
    window.document.body.innerHTML = '<form id="login-form"><fieldset>'
        + '<div class="field email"><input id="email" type="email"></div>'
        + section
        + toolbar
        + '</fieldset></form>';

    return asDom(window.document);
}

/**
 * @returns {Promise<void>}
 */
async function settled() {
    await new Promise((resolve) => setImmediate(resolve));
}

/** @returns {import('Hryvinskyi_CustomerSignInFrontend/js/login-alternatives').LoginAlternatives} */
function widget() {
    return /** @type {import('Hryvinskyi_CustomerSignInFrontend/js/login-alternatives').LoginAlternatives} */ (
        loadModule('Hryvinskyi_CustomerSignInFrontend/js/login-alternatives')
    );
}

/**
 * @param {Document} document
 * @param {string} selector
 * @returns {Element}
 */
function element(document, selector) {
    const found = document.querySelector(selector);
    if (found === null) {
        throw new Error('The page has no ' + selector);
    }

    return found;
}

const TOOLBAR = '<div class="actions-toolbar"><button type="submit">Sign In</button></div>';

test('the section moves to right after the form\'s actions toolbar and shows there', () => {
    const document = signInForm(TOOLBAR);
    const section = element(document, '#section');

    widget().mount(CONFIG, section);

    assert.equal(element(document, '.actions-toolbar').nextElementSibling, section);
    assert.equal(section.hasAttribute('hidden'), false);
});

test('a section the widget was started on before stays where the first start put it', () => {
    const document = signInForm(TOOLBAR);
    const section = element(document, '#section');
    const toolbar = element(document, '.actions-toolbar');
    const sectionWidget = widget();
    sectionWidget.mount(CONFIG, section);
    toolbar.before(section);

    sectionWidget.mount(CONFIG, section);

    assert.equal(toolbar.previousElementSibling, section);
});

test('in a form without an actions toolbar the section stays hidden where it was printed', () => {
    const document = signInForm('');
    const section = element(document, '#section');

    widget().mount(CONFIG, section);

    assert.equal(element(document, '.field.email').nextElementSibling, section);
    assert.equal(section.hasAttribute('hidden'), true);
});

test('a section whose actions are all hidden stays hidden, and shows once one of them is shown', async () => {
    const document = signInForm(TOOLBAR, '<div id="section" hidden><div class="or">or</div>'
        + '<div class="group"><div id="later" hidden><button type="button" class="action secondary">Later</button></div></div>'
        + '</div>');
    const section = element(document, '#section');

    widget().mount(CONFIG, section);
    await settled();
    const before = section.hasAttribute('hidden');
    element(document, '#later').removeAttribute('hidden');
    await settled();

    assert.deepEqual([before, section.hasAttribute('hidden')], [true, false]);
    assert.equal(element(document, '.actions-toolbar').nextElementSibling, section);
});
