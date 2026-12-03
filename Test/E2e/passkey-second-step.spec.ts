/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import type { Request } from '@hryvinskyi/magento2-e2e';
import { test } from './sign-in-test';
import { VirtualAuthenticator } from './virtual-authenticator';

test.describe('a password sign-in of a customer with a passkey is finished with the passkey', () => {
    test.skip(({ browserName }) => browserName !== 'chromium', 'only Chromium has a virtual authenticator to hold the passkey');

    test('the second-step page asks for the passkey as soon as it opens, and the answer opens the account', {
        tag: MUTATING_TAG,
    }, async ({ page, registered, signIn, security, secondStep }) => {
        await VirtualAuthenticator.attachTo(page);
        const customer = await registered('passkey-second-step');
        await signIn.open();
        await signIn.signInWithPassword(customer.email, customer.password);
        await signIn.expectAccountPage();
        await security.open();
        await security.addPasskey('Laptop');
        await signIn.signOut();

        // The sign-in page's autofill would answer with the passkey by itself; it is kept out, so the password is the
        // first step.
        await page.route('**/customersignin/passkey/signInOptions/', route => route.abort());
        const calls: string[] = [];
        page.on('request', (request: Request) => {
            if (request.method() === 'POST' && /\/customersignin\/passkey\/(verifyOptions|verify)\/$/.test(request.url())) {
                calls.push(request.url().split('/').filter(Boolean).pop() ?? '');
            }
        });

        await signIn.open();
        await signIn.signInWithPassword(customer.email, customer.password);
        await secondStep.expectShown();

        // No button is pressed: the page asks for the passkey by itself, and its answer finishes the sign-in.
        await signIn.expectAccountPage();
        await expect(page.getByText(customer.email)).toBeVisible();
        expect(calls).toEqual(['verifyOptions', 'verify']);
    });
});
