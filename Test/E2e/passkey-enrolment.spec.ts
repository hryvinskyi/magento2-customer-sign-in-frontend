/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { test } from './sign-in-test';
import { VirtualAuthenticator } from './virtual-authenticator';

/** The day a message of the shop names, "2026-12-02 07:06" in the store's time zone, as the account page words a date. */
function dayAsTheAccountPageWordsIt(html: string): string {
    const stamp = /(\d{4})-(\d{2})-(\d{2}) \d{2}:\d{2}/.exec(html);

    if (stamp === null) {
        throw new Error(`The message names no date and time like 2026-12-02 07:06. Its HTML: ${html.slice(0, 500)}`);
    }

    const day = Date.UTC(Number(stamp[1]), Number(stamp[2]) - 1, Number(stamp[3]));
    // The store keeps its own time zone, so its day may be one off the day this machine is on, and no more.
    expect(Math.abs(day - Date.now())).toBeLessThan(2 * 24 * 3600 * 1000);

    return new Date(day).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
}

test.describe('a passkey is added on Sign-in & Security', () => {
    test.skip(({ browserName }) => browserName !== 'chromium', 'only Chromium has a virtual authenticator to answer the prompt');

    test('a customer who signed in just now names a passkey, sees it listed with its name and date, and is emailed about it', {
        tag: MUTATING_TAG,
    }, async ({ page, registered, signIn, security, mailbox }) => {
        const authenticator = await VirtualAuthenticator.attachTo(page);
        // Registering does not count as a sign-in for changing methods, so the customer signs in with the password first.
        const customer = await registered('passkey-add');
        await signIn.open();
        await signIn.signInWithPassword(customer.email, customer.password);
        await signIn.expectAccountPage();

        await security.open();
        // A browser with passkeys is shown neither the note for a browser without them nor an empty message box.
        await expect(security.passkeySection().getByText('This browser cannot create passkeys.')).toBeHidden();
        await expect(security.passkeySection().getByRole('alert')).toBeHidden();
        await security.addPasskey('Laptop');

        const mail = await mailbox.waitFor(customer.email, 'sign-in method was added');
        const row = security.passkeyRow('Laptop');
        await expect(row).toContainText(dayAsTheAccountPageWordsIt(mail.html));
        await expect(row).toContainText('Never');
        expect(mail.html).toContain('Passkey');
        expect(mail.html).toContain('Laptop');
        expect(await authenticator.credentials()).toHaveLength(1);
    });
});
