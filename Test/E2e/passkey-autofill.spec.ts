/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import type { Request } from '@hryvinskyi/magento2-e2e';
import { test } from './sign-in-test';
import { VirtualAuthenticator } from './virtual-authenticator';

/** The sessionStorage key the page's recorder of credential requests writes to; it survives the navigation a sign-in ends with. */
const MEDIATION_LOG = 'e2e-credential-mediations';

test.describe('a passkey is offered in the email field and signs the visitor in', () => {
    test.skip(({ browserName }) => browserName !== 'chromium', 'only Chromium has a virtual authenticator to hold the passkey');

    test('focusing the email field of the sign-in page lists the passkey, and choosing it opens the account', {
        tag: MUTATING_TAG,
    }, async ({ page, storefront, registered, signIn, security }) => {
        await VirtualAuthenticator.attachTo(page);
        const customer = await registered('passkey-autofill');
        await signIn.open();
        await signIn.signInWithPassword(customer.email, customer.password);
        await signIn.expectAccountPage();
        await security.open();
        await security.addPasskey('Laptop');
        await signIn.signOut();

        // Records how each request for a credential asks the browser: a conditional one waits in the autofill list.
        await page.addInitScript(key => {
            const credentials = navigator.credentials;
            const original = credentials.get.bind(credentials);

            credentials.get = options => {
                const seen: unknown = JSON.parse(sessionStorage.getItem(key) ?? '[]');
                const kinds = Array.isArray(seen) ? seen : [];
                sessionStorage.setItem(key, JSON.stringify([...kinds, options?.mediation ?? 'none']));

                return original(options);
            };
        }, MEDIATION_LOG);
        const calls: string[] = [];
        page.on('request', (request: Request) => {
            if (request.method() === 'POST' && /\/customersignin\/passkey\/(signInOptions|signIn)\/$/.test(request.url())) {
                calls.push(request.url().split('/').filter(Boolean).pop() ?? '');
            }
        });

        // The passkey is picked in the browser's autofill as soon as the page asks; the post that ends the sign-in waits
        // here, so the page can be read while it is still the sign-in page.
        let release: () => void = () => undefined;
        const picked = new Promise<void>(resolve => {
            release = resolve;
        });
        await page.route('**/customersignin/passkey/signIn/', async route => {
            await picked;
            await route.fallback();
        });

        await storefront.open('customer/account/login/');
        await expect(signIn.form()).toBeVisible();
        await expect(signIn.email()).toHaveAttribute('autocomplete', /\bwebauthn\b/);
        await signIn.email().focus();
        release();

        // No button is pressed and nothing is typed: the passkey the autofill offers is the way in.
        await signIn.expectAccountPage();
        await expect(page.getByText(customer.email)).toBeVisible();
        expect(calls).toEqual(['signInOptions', 'signIn']);
        const mediations: unknown = JSON.parse((await page.evaluate(key => sessionStorage.getItem(key), MEDIATION_LOG)) ?? '[]');
        expect(mediations).toContain('conditional');
    });
});
