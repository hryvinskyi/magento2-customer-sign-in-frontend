/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

import { expect, MUTATING_TAG } from '@hryvinskyi/magento2-e2e';
import { test } from './sign-in-test';
import { PERIOD_SECONDS, totpCode } from './totp';

test('the second-step page shows one way at a time, keeps the recovery code open after a wrong one, and the app opens the account', {
    tag: MUTATING_TAG,
}, async ({ registered, signIn, security, secondStep, page }) => {
    const customer = await registered('second-step-panels');
    await signIn.open();
    await signIn.signInWithPassword(customer.email, customer.password);
    await signIn.expectAccountPage();
    await security.open();
    const secret = await security.startAppSetup();
    await security.confirmAppSetup(totpCode(secret, Date.now()));
    await signIn.signOut();

    await signIn.open();
    await signIn.signInWithPassword(customer.email, customer.password);
    await secondStep.expectShown();
    await expect(secondStep.heading()).toHaveText('Two-step verification');
    await expect(secondStep.appCodeField()).toBeVisible();
    await expect(secondStep.recoveryCodeField()).toHaveCount(0);

    await secondStep.switchLink('Use a recovery code instead').click();
    await expect(secondStep.heading()).toHaveText('Sign in with a recovery code');
    await expect(secondStep.appCodeField()).toHaveCount(0);

    await secondStep.verifyWithRecoveryCode('WRONG-CODE1');
    await expect(page.getByText('That did not work. Try again.')).toBeVisible();
    await expect(secondStep.heading()).toHaveText('Sign in with a recovery code');

    await secondStep.switchLink('Use authenticator app instead').click();
    // A code of the step after the one that turned the app on: a step is accepted once.
    await secondStep.verifyWithAppCode(totpCode(secret, Date.now() + PERIOD_SECONDS * 1000));
    await signIn.expectAccountPage();
});
