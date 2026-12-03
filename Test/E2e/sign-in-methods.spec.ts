/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { ADMIN_TAG, expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { codeOf } from './email-sign-in-pages';
import { linkTo } from './mailbox';
import { test } from './sign-in-test';
import type { MethodGroup } from './sign-in-methods-page';
import { PERIOD_SECONDS, totpCode } from './totp';

// This file is the one that switches sign-in methods on and off for the website, and the tests that need a method on
// share it: files run side by side, so a method that is off for a while would break a test of another file that needs it.
// Its tests run one after another, and each one puts the setting back, also when it fails.
test.describe.configure({ mode: 'default' });
// The admin's session cookie must not end up in a trace.
test.use({ trace: 'off' });

const WORDING = {
    emailRefused: 'Email sign-in is not available.',
} as const;

test('the "Email me a sign-in code" button, shown under the Sign In button, reaches the code page with the password empty, and the mailed code signs the customer in', {
    tag: MUTATING_TAG,
}, async ({ registered, signIn, emailSignIn, mailbox }) => {
    const customer = await registered('email-button');

    await signIn.open();
    await signIn.expectAlternativesUnderSignIn();
    await signIn.email().fill(customer.email);
    await signIn.emailCodeButton().click();

    await emailSignIn.expectCodePage();
    const mail = await mailbox.waitFor(customer.email, 'Your sign-in code');
    await emailSignIn.enterCode(codeOf(mail.html));
    await signIn.expectAccountPage();
});

test('the standalone start page reaches the code page, and the link of the email asks for one more press before it signs in', {
    tag: MUTATING_TAG,
}, async ({ registered, signIn, emailSignIn, mailbox, page }) => {
    const customer = await registered('email-link');

    await emailSignIn.openStart();
    await emailSignIn.requestFromStart(customer.email);
    await emailSignIn.expectCodePage();

    const mail = await mailbox.waitFor(customer.email, 'Your sign-in code');
    await page.goto(linkTo(mail.html, 'Sign in'));
    await expect(page.getByText(`You are about to sign in as ${customer.email}.`)).toBeVisible();
    await page.getByRole('button', { name: 'Continue signing in' }).click();
    await signIn.expectAccountPage();
});

test('Enter in the password field signs in with the password, not by emailing a code', {
    tag: MUTATING_TAG,
}, async ({ registered, signIn }) => {
    const customer = await registered('enter-key');

    await signIn.open();
    await signIn.signInWithEnter(customer.email, customer.password);

    await signIn.expectAccountPage();
});

/** Puts a group's "Enable" field back to what the default scope says, from a page of its own. */
async function restore(methods: { openForWebsite(): Promise<void>; useDefault(group: MethodGroup): Promise<void> }, group: MethodGroup): Promise<void> {
    await methods.openForWebsite();
    await methods.useDefault(group);
}

test('with email sign-in off for the website its button is gone and the start page\'s form answers "not available"', {
    tag: ADMIN_TAG,
}, async ({ registered, signIn, emailSignIn, methods, page }) => {
    const customer = await registered('email-off');

    try {
        await methods.openForWebsite();
        await methods.setEnabled('email', false);

        // The standalone start page stays reachable; its form is refused with the wording, back on the sign-in page.
        await emailSignIn.openStart();
        await emailSignIn.requestFromStart(customer.email);
        await expect(page.getByText(WORDING.emailRefused).first()).toBeVisible();
        await expect(page).toHaveURL(/\/customer\/account\/login\/?/);

        await signIn.open();
        await expect(signIn.emailCodeButton()).toHaveCount(0);
    } finally {
        await restore(methods, 'email');
    }

    await signIn.open();
    await expect(signIn.emailCodeButton()).toBeVisible();
});

test('a customer whose authenticator app is switched off for the website still gives its code at the second step and signs in', {
    tag: ADMIN_TAG,
}, async ({ registered, signIn, security, secondStep, methods }) => {
    const customer = await registered('totp-off');
    await signIn.open();
    await signIn.signInWithPassword(customer.email, customer.password);
    await signIn.expectAccountPage();
    await security.open();
    const secret = await security.startAppSetup();
    await security.confirmAppSetup(totpCode(secret, Date.now()));
    await signIn.signOut();

    try {
        await methods.openForWebsite();
        await methods.setEnabled('totp', false);

        await signIn.open();
        await signIn.signInWithPassword(customer.email, customer.password);
        await secondStep.expectShown();
        // A code of the step after the one that turned the app on: a step is accepted once.
        await secondStep.verifyWithAppCode(totpCode(secret, Date.now() + PERIOD_SECONDS * 1000));
        await signIn.expectAccountPage();

        await security.open();
        await expect(security.appSection()).toHaveCount(0);
    } finally {
        await restore(methods, 'totp');
    }
});
