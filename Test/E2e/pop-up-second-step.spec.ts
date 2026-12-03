/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import type { Page } from '@hryvinskyi/magento2-e2e';
import { test } from './sign-in-test';
import { totpCode } from './totp';

/**
 * Posts the sign-in pop-up's JSON to the pop-up's endpoint from a page of the shop, the way the storefront's own sign-in
 * action does: a JSON body, the XHR headers and the page's form key. Answers the address the pop-up goes to.
 */
async function postPopUpSignIn(page: Page, endpoint: string, email: string, password: string): Promise<string> {
    const answer: unknown = await page.evaluate(async ({ target, username, secret }) => {
        const formKey = document.cookie.split('; ').find(entry => entry.startsWith('form_key='))?.slice('form_key='.length) ?? '';
        const response = await fetch(target, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json, text/javascript, */*; q=0.01',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ username, password: secret, form_key: formKey }),
        });

        return response.json();
    }, { target: endpoint, username: email, secret: password });

    const redirectUrl = typeof answer === 'object' && answer !== null && 'redirectUrl' in answer ? answer.redirectUrl : undefined;

    if (typeof redirectUrl !== 'string') {
        throw new Error(`The pop-up's sign-in answered no redirectUrl: ${JSON.stringify(answer)}`);
    }

    return redirectUrl;
}

// The test turns the authenticator app on for its own customer and changes no configuration, so it runs beside the
// other files; it needs the app method enabled, which no test of another file switches off for long.
test('a password sign-in the sign-in pop-up parks leads to the second step page, which says to finish signing in', {
    tag: MUTATING_TAG,
}, async ({ registered, signIn, security, secondStep, storefront, page }) => {
    const customer = await registered('popup-step');
    await signIn.open();
    await signIn.signInWithPassword(customer.email, customer.password);
    await signIn.expectAccountPage();
    await security.open();
    const secret = await security.startAppSetup();
    await security.confirmAppSetup(totpCode(secret, Date.now()));
    await signIn.signOut();

    await storefront.open('customer/account/login/');
    await expect(async () => {
        const cookie = (await page.context().cookies()).find(entry => entry.name === 'form_key');

        expect(cookie?.value ?? '').not.toBe('');
    }).toPass();
    // The pop-up's script follows the redirect address and shows nothing of the answer, so the page it lands on has to
    // say what is going on.
    const redirectUrl = await postPopUpSignIn(page, storefront.url('customer/ajax/login'), customer.email, customer.password);
    await page.goto(redirectUrl);

    await secondStep.expectShown();
    await expect(page.getByText('Finish signing in with your second step.').first()).toBeVisible();
});
