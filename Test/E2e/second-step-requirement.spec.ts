/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { ADMIN_TAG, expect } from '@hryvinskyi/magento2-e2e';
import { test } from './sign-in-test';
import { newCustomer } from './sign-up-page';
import { VirtualAuthenticator } from './virtual-authenticator';

// The requirement is configuration of the whole website: while it is on for a group, every customer of that group who
// signs in is sent to Sign-in & Security. The other tests of this package sign in customers of the default group, so
// the requirement here is set for the Retailer group and the customer is moved into it; the setting is on only for as
// long as the customer's sign-in takes, and is put back in every case, also when the test fails.
test.describe.configure({ mode: 'default' });
// The admin's session cookie must not end up in a trace.
test.use({ trace: 'off' });

const REQUIRED_GROUP = 'Retailer';

test.describe('a store that requires a second sign-in step from a customer group', () => {
    test.skip(({ browserName }) => browserName !== 'chromium', 'only Chromium has a virtual authenticator to hold the passkey');

    test('sends a customer of that group without a second step to Sign-in & Security with a notice, and My Account opens once a passkey is added', {
        tag: ADMIN_TAG,
    }, async ({ page, storefront, signUp, signIn, security, methods, customers }) => {
        await VirtualAuthenticator.attachTo(page);
        const customer = newCustomer('second-step-required');
        await signUp.register(customer);
        const customerId = await signUp.signedInCustomerId();
        await signIn.signOut();
        await customers.moveToGroup(customerId, REQUIRED_GROUP);

        try {
            await methods.openForWebsite();
            await methods.requireSecondStepFor([REQUIRED_GROUP]);

            await signIn.open();
            await signIn.signInWithPassword(customer.email, customer.password);

            await expect(page).toHaveURL(/\/customersignin\/security\/?/);
            await expect(security.requirementNotice()).toBeVisible();
            await security.waitForScripts();

            // A passkey is the customer's second step; signing in again would ask for it, so the session goes on.
            await security.addPasskey('Laptop');

            await storefront.open('customer/account/');
            await signIn.expectAccountPage();
            await security.open();
            await expect(security.passkeyRow('Laptop')).toBeVisible();
            await expect(security.requirementNotice()).toHaveCount(0);
        } finally {
            await methods.openForWebsite();
            await methods.stopRequiringSecondStep();
        }
    });
});
